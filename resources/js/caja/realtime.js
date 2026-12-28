import axios from "axios";

const MAX_PROCESSED_CACHE = 500;
const MAX_FEED_ITEMS = 25;

function escapeHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatQty(qty) {
    const n = parseFloat(qty || 0);
    return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, "");
}

class CajaSoundPlayer {
    constructor() {
        this.audioCtx = null;
    }

    play(prioridad = "normal") {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;

            if (!this.audioCtx) {
                this.audioCtx = new AudioCtx();
            }
            if (this.audioCtx.state === "suspended") {
                this.audioCtx.resume().catch(() => {});
            }

            const now = this.audioCtx.currentTime;
            const freqs = prioridad === "alta" ? [880, 1174.66] : [783.99];

            freqs.forEach((freq, idx) => {
                const osc = this.audioCtx.createOscillator();
                const gain = this.audioCtx.createGain();
                const start = now + idx * 0.12;

                osc.type = "sine";
                osc.frequency.setValueAtTime(freq, start);

                gain.gain.setValueAtTime(0.001, start);
                gain.gain.exponentialRampToValueAtTime(0.14, start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, start + 0.22);

                osc.connect(gain);
                gain.connect(this.audioCtx.destination);

                osc.start(start);
                osc.stop(start + 0.24);
            });
        } catch (_err) {
            // AudioContext bloqueado antes de interacción del usuario
        }
    }
}

class AppRealtimeClient {
    constructor(config) {
        this.config = config;
        this.isCaja = Boolean(config.permissions?.verCaja);
        this.lastEventId = 0;
        this.noLeidas = 0;
        this.notificaciones = [];
        this.settings = {
            notificar_nuevo_pedido: true,
            notificar_pedido_listo: true,
            sonido_notificacion: true,
        };
        this.processedIds = new Set();
        this.processedKeys = new Set();
        this.eventSource = null;
        this.pollTimer = null;
        this.sseFailures = 0;
        this.mode = "idle";
        this.sound = new CajaSoundPlayer();
        this.localChannel = null;
    }

    async init() {
        if (this.isCaja) {
            this.bindUiHandlers();
        }
        window.addEventListener("beforeunload", () => this.destroy());
        await this.connect();
    }

    async connect() {
        // Sin cursor inicial, el servidor volvería a enviar eventos históricos.
        if (!(await this.bootstrap())) {
            this.setConnectionState("reconnecting");
            this.bootstrapTimer = window.setTimeout(() => this.connect(), 5000);
            return;
        }
        this.connectEchoIfAvailable();
        this.connectLocalBroadcastChannel();
        this.startStream();

        document.addEventListener("visibilitychange", () => {
            if (!document.hidden && this.mode !== "sse") {
                this.pollOnce();
            }
        });
    }

    async bootstrap() {
        try {
            const url = this.isCaja
                ? this.config.routes.index
                : this.config.routes.realtimeEventos;

            const { data } = await axios.get(url, {
                headers: { Accept: "application/json" },
            });

            if (!data?.success || !Number.isSafeInteger(data.last_event_id) || data.last_event_id < 0) return false;

            this.lastEventId = data.last_event_id;
            if (data.config) {
                this.settings = { ...this.settings, ...data.config };
            }

            if (this.isCaja) {
                this.noLeidas = Number(data.no_leidas || 0);
                this.notificaciones = Array.isArray(data.notificaciones)
                    ? data.notificaciones
                    : [];
                this.notificaciones.forEach((n) => this.rememberProcessed(n));
                this.renderAll();
            }
            return true;
        } catch (error) {
            console.warn("Error inicializando sincronización en tiempo real:", error);
        }
    }

    startStream() {
        if (typeof window.EventSource === "undefined") {
            this.startPollingFallback();
            return;
        }

        this.stopPollingFallback();
        this.closeEventSource();

        const streamBase =
            this.config.routes.realtimeStream || this.config.routes.stream;
        const url = new URL(streamBase, window.location.origin);
        url.searchParams.set("last_event_id", String(this.lastEventId));

        this.setConnectionState("connecting");

        try {
            const es = new EventSource(url.toString(), {
                withCredentials: true,
            });
            this.eventSource = es;

            es.onopen = () => {
                this.sseFailures = 0;
                this.mode = "sse";
                this.setConnectionState("connected");
            };

            const onRealtimeMessage = (event) => {
                try {
                    const payload = JSON.parse(event.data);
                    this.handleIncomingEvent(payload, "sse");
                } catch (err) {
                    console.warn("Payload SSE inválido:", err);
                }
            };

            es.addEventListener("app.realtime", onRealtimeMessage);
            es.addEventListener("caja.notificacion", onRealtimeMessage);

            es.onerror = () => {
                this.sseFailures += 1;
                if (this.sseFailures >= 4) {
                    this.closeEventSource();
                    this.startPollingFallback();
                } else {
                    this.setConnectionState("reconnecting");
                }
            };
        } catch (_err) {
            this.startPollingFallback();
        }
    }

    startPollingFallback() {
        if (this.pollTimer) return;
        this.mode = "poll";
        this.setConnectionState("fallback");

        this.pollOnce();
        this.pollTimer = window.setInterval(() => {
            this.pollOnce();
        }, 2500);
    }

    stopPollingFallback() {
        if (this.pollTimer) {
            window.clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
    }

    async pollOnce() {
        try {
            const url = this.isCaja
                ? this.config.routes.index
                : this.config.routes.realtimeEventos;

            const { data } = await axios.get(url, {
                params: { after_id: this.lastEventId },
                headers: { Accept: "application/json" },
            });

            if (!data?.success) return;

            if (data.config) {
                this.settings = { ...this.settings, ...data.config };
            }

            if (Array.isArray(data.eventos)) {
                data.eventos.forEach((ev) =>
                    this.handleIncomingEvent(ev, "poll")
                );
            }

            if (typeof data.last_event_id === "number") {
                this.lastEventId = Math.max(
                    this.lastEventId,
                    data.last_event_id
                );
            }

            if (this.isCaja && typeof data.no_leidas === "number") {
                this.noLeidas = data.no_leidas;
                this.renderBadges();
            }
        } catch (error) {
            console.warn("Error en polling incremental:", error);
        }
    }

    connectEchoIfAvailable() {
        if (!window.Echo || typeof window.Echo.private !== "function") {
            return;
        }

        try {
            const channels = [];
            if (this.isCaja) channels.push("caja.notificaciones");
            if (this.config.permissions?.verMesas)
                channels.push("mesas.actualizaciones");
            if (this.config.permissions?.verCocina)
                channels.push("cocina.comandas");
            if (this.config.permissions?.verBarra)
                channels.push("barra.comandas");

            channels.forEach((ch) => {
                window.Echo.private(ch).listen(".caja.notificacion", (payload) => {
                    this.handleIncomingEvent(payload, "echo");
                });
            });
        } catch (error) {
            console.warn("Echo no pudo suscribirse:", error);
        }
    }

    connectLocalBroadcastChannel() {
        if (typeof window.BroadcastChannel === "undefined") {
            return;
        }

        try {
            this.localChannel = new BroadcastChannel("mesas-update");
            this.localChannel.addEventListener("message", (event) => {
                if (event.data?.force_sync) {
                    this.pollOnce();
                }
            });
        } catch (_err) {
            // BroadcastChannel opcional
        }
    }

    rememberProcessed(evento) {
        if (!evento) return;
        const id = Number(evento.id || 0);
        if (id > 0) {
            this.processedIds.add(id);
            this.lastEventId = Math.max(this.lastEventId, id);
        }
        if (evento.event_key) {
            this.processedKeys.add(String(evento.event_key));
        }
        if (this.processedIds.size > MAX_PROCESSED_CACHE) {
            const firstId = this.processedIds.values().next().value;
            this.processedIds.delete(firstId);
        }
        if (this.processedKeys.size > MAX_PROCESSED_CACHE) {
            const firstKey = this.processedKeys.values().next().value;
            this.processedKeys.delete(firstKey);
        }
    }

    isDuplicate(evento) {
        if (!evento) return true;
        const id = Number(evento.id || 0);
        if (id > 0 && this.processedIds.has(id)) {
            return true;
        }
        if (evento.event_key && this.processedKeys.has(String(evento.event_key))) {
            return true;
        }
        return false;
    }

    handleIncomingEvent(evento, source = "sse") {
        if (!evento || this.isDuplicate(evento)) {
            return;
        }

        this.rememberProcessed(evento);

        const esAlertaVisible = Boolean(evento.mostrar_alerta);

        if (this.isCaja && esAlertaVisible) {
            this.notificaciones.unshift(evento);
            if (this.notificaciones.length > MAX_FEED_ITEMS) {
                this.notificaciones.length = MAX_FEED_ITEMS;
            }
            if (!evento.leida) {
                this.noLeidas += 1;
            }
            this.renderAll();
            this.triggerAlertFeedback(evento);
        }

        // Evento global para todos los módulos (Mesas, POS, Cocina, Barra, Caja, Pago, Dashboard)
        window.dispatchEvent(
            new CustomEvent("app:realtime", {
                detail: { evento, source },
            })
        );

        // Evento retrocompatible para widgets de Caja
        if (this.isCaja) {
            window.dispatchEvent(
                new CustomEvent("caja:notificacion", {
                    detail: { evento, source },
                })
            );
        }
    }

    playNotificationSound(prioridad = "normal") {
        if (this.settings.sonido_notificacion) {
            this.sound.play(prioridad);
        }
    }

    triggerAlertFeedback(evento) {
        this.playNotificationSound(evento.prioridad || "normal");

        if (typeof window.showToast === "function") {
            const toastType =
                evento.tipo === "cuenta_solicitada"
                    ? "warning"
                    : evento.tipo === "pedido_cancelado"
                      ? "error"
                      : evento.tipo === "pedido_listo"
                        ? "success"
                        : "info";

            window.showToast(
                `<strong>${escapeHtml(evento.titulo)}</strong><br><small>${escapeHtml(evento.mensaje)}</small>`,
                toastType
            );
        }
    }

    setConnectionState(state) {
        const dot = document.getElementById("cajaRealtimeStatusDot");
        const label = document.getElementById("cajaRealtimeStatusLabel");

        const meta = {
            connected: {
                cls: "is-connected",
                text: this.config.lang?.live || "En vivo",
            },
            fallback: {
                cls: "is-fallback",
                text: this.config.lang?.synced || "Sincronizado",
            },
            reconnecting: {
                cls: "is-reconnecting",
                text: this.config.lang?.reconnecting || "Reconectando...",
            },
            connecting: {
                cls: "is-reconnecting",
                text: this.config.lang?.connecting || "Conectando...",
            },
        }[state] || { cls: "", text: "" };

        if (dot) {
            dot.classList.remove("is-connected", "is-fallback", "is-reconnecting");
            if (meta.cls) dot.classList.add(meta.cls);
            dot.title = meta.text;
        }
        if (label) {
            label.textContent = meta.text;
        }

        window.dispatchEvent(
            new CustomEvent("caja:realtime-state", { detail: { state } })
        );
    }

    renderAll() {
        if (!this.isCaja) return;
        this.renderBadges();
        this.renderHeaderDropdown();
        this.renderLivePanel();
    }

    renderBadges() {
        const badge = document.getElementById("cajaNotifBadge");
        const tabBadge = document.getElementById("cajaTabComandasBadge");
        const countText = this.noLeidas > 99 ? "99+" : String(this.noLeidas);

        [badge, tabBadge].forEach((el) => {
            if (!el) return;
            el.textContent = countText;
            el.style.display = this.noLeidas > 0 ? "inline-flex" : "none";
        });
    }

    buildNotificationActionUrl(evento) {
        const pedido = evento.payload?.pedido;
        const pedidoId = evento.pedido_id || pedido?.id;
        if (!pedidoId) return this.config.routes.cajaIndex;

        const puedePagar =
            Boolean(pedido?.puede_pagar) ||
            evento.tipo === "cuenta_solicitada";

        if (puedePagar && this.config.permissions?.procesarPagos) {
            return this.config.routes.pagoTemplate.replace(":id", pedidoId);
        }

        if (this.config.permissions?.verMesas) {
            return this.config.routes.editTemplate.replace(":id", pedidoId);
        }

        return this.config.routes.cajaIndex;
    }

    getTipoMeta(tipo) {
        switch (tipo) {
            case "comanda_generada":
                return { icon: "fas fa-utensils", badge: "badge-warning" };
            case "cuenta_solicitada":
                return { icon: "fas fa-cash-register", badge: "badge-danger" };
            case "pedido_listo":
                return { icon: "fas fa-check-circle", badge: "badge-success" };
            case "pedido_cancelado":
                return { icon: "fas fa-ban", badge: "badge-secondary" };
            default:
                return { icon: "fas fa-bell", badge: "badge-info" };
        }
    }

    renderHeaderDropdown() {
        const list = document.getElementById("cajaNotifList");
        if (!list) return;

        if (!this.notificaciones.length) {
            list.innerHTML = `
                <div class="caja-notif-empty text-center text-muted py-4 px-3">
                    <i class="far fa-bell-slash d-block mb-2"></i>
                    <small>${escapeHtml(this.config.lang?.empty || "Sin notificaciones recientes")}</small>
                </div>
            `;
            return;
        }

        list.innerHTML = this.notificaciones
            .slice(0, 12)
            .map((n) => {
                const { icon, badge } = this.getTipoMeta(n.tipo);
                const url = this.buildNotificationActionUrl(n);
                const unreadClass = n.leida ? "" : "is-unread";

                return `
                    <a href="${escapeHtml(url)}"
                       class="dropdown-item caja-notif-item ${unreadClass}"
                       data-notif-id="${Number(n.id)}">
                        <div class="d-flex align-items-start">
                            <span class="badge ${badge} caja-notif-icon mr-2 mt-1">
                                <i class="${icon}"></i>
                            </span>
                            <div class="caja-notif-body flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="caja-notif-title">${escapeHtml(n.titulo)}</strong>
                                    <small class="text-muted ml-2">${escapeHtml(n.hora || "")}</small>
                                </div>
                                <div class="caja-notif-msg text-muted">${escapeHtml(n.mensaje)}</div>
                            </div>
                        </div>
                    </a>
                `;
            })
            .join("");
    }

    buildLiveItemsBreakdown(pedido) {
        const items = pedido?.detalles || pedido?.resumen_items || [];
        if (!Array.isArray(items) || items.length === 0) return "";

        const chips = items
            .slice(0, 6)
            .map((it) => {
                const precio =
                    it.subtotal_neto !== undefined
                        ? ` · S/.${parseFloat(it.subtotal_neto).toFixed(2)}`
                        : "";
                return `<span class="caja-live-item-chip">
                    <strong>${formatQty(it.cantidad)}x</strong> ${escapeHtml(it.nombre)}${precio}
                </span>`;
            })
            .join("");

        const extra =
            items.length > 6
                ? `<span class="caja-live-item-chip text-muted">+${items.length - 6} ${escapeHtml(this.config.lang?.moreItems || "")}</span>`
                : "";

        return `<div class="caja-live-items-chips mt-2">${chips}${extra}</div>`;
    }

    renderLivePanel() {
        const container = document.getElementById("cajaComandasVivoList");
        if (!container) return;

        if (!this.notificaciones.length) {
            container.innerHTML = `
                <div class="text-center text-muted py-5">
                    <i class="fas fa-satellite-dish fa-2x mb-2"></i>
                    <p class="mb-0">${escapeHtml(this.config.lang?.waitingOrders || "Esperando comandas en tiempo real...")}</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.notificaciones
            .map((n) => {
                const { icon, badge } = this.getTipoMeta(n.tipo);
                const pedido = n.payload?.pedido;
                const pedidoId = n.pedido_id || pedido?.id;
                const unreadClass = n.leida ? "" : "is-unread";
                const puedePagar =
                    Boolean(pedido?.puede_pagar) ||
                    n.tipo === "cuenta_solicitada";

                let actionButtons = "";
                if (pedidoId) {
                    if (puedePagar && this.config.permissions?.procesarPagos) {
                        const pagoUrl = this.config.routes.pagoTemplate.replace(
                            ":id",
                            pedidoId
                        );
                        actionButtons += `
                            <a href="${escapeHtml(pagoUrl)}" class="btn btn-primary btn-xs mr-1 js-notif-read-link" data-notif-id="${Number(n.id)}">
                                <i class="fas fa-cash-register mr-1"></i>${escapeHtml(this.config.lang?.charge || "Cobrar")}
                            </a>
                        `;
                    }
                    if (this.config.permissions?.verMesas) {
                        const editUrl = this.config.routes.editTemplate.replace(
                            ":id",
                            pedidoId
                        );
                        actionButtons += `
                            <a href="${escapeHtml(editUrl)}" class="btn btn-outline-info btn-xs js-notif-read-link" data-notif-id="${Number(n.id)}">
                                <i class="fas fa-eye mr-1"></i>${escapeHtml(this.config.lang?.viewOrder || "Ver Pedido")}
                            </a>
                        `;
                    }
                }

                return `
                    <div class="caja-live-card ${unreadClass}" data-notif-id="${Number(n.id)}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex align-items-start">
                                <span class="badge ${badge} caja-notif-icon mr-2 mt-1">
                                    <i class="${icon}"></i>
                                </span>
                                <div>
                                    <div class="font-weight-bold">${escapeHtml(n.titulo)}</div>
                                    <div class="text-muted small">${escapeHtml(n.mensaje)}</div>
                                    ${this.buildLiveItemsBreakdown(pedido)}
                                </div>
                            </div>
                            <div class="text-right ml-2 flex-shrink-0">
                                <small class="text-muted d-block">${escapeHtml(n.hora || "")}</small>
                                ${
                                    !n.leida
                                        ? `<button type="button" class="btn btn-link btn-xs p-0 js-mark-notif-read" data-notif-id="${Number(n.id)}">
                                            ${escapeHtml(this.config.lang?.markRead || "Marcar leída")}
                                           </button>`
                                        : ""
                                }
                            </div>
                        </div>
                        ${
                            actionButtons
                                ? `<div class="mt-2 d-flex flex-wrap">${actionButtons}</div>`
                                : ""
                        }
                    </div>
                `;
            })
            .join("");
    }

    async markAsRead(notifId) {
        if (!this.isCaja) return;
        const id = Number(notifId);
        if (!id) return;

        const target = this.notificaciones.find((n) => Number(n.id) === id);
        if (target && !target.leida) {
            target.leida = true;
            this.noLeidas = Math.max(0, this.noLeidas - 1);
            this.renderAll();
        }

        try {
            const url = this.config.routes.leerTemplate.replace(":id", id);
            const { data } = await axios.post(url, {});
            if (typeof data?.no_leidas === "number") {
                this.noLeidas = data.no_leidas;
                this.renderBadges();
            }
        } catch (_err) {
            // No bloquear navegación
        }
    }

    async markAllAsRead() {
        if (!this.isCaja) return;
        this.notificaciones.forEach((n) => {
            n.leida = true;
        });
        this.noLeidas = 0;
        this.renderAll();

        try {
            await axios.post(this.config.routes.leerTodas, {});
        } catch (error) {
            console.warn("No se pudieron marcar todas como leídas:", error);
        }
    }

    bindUiHandlers() {
        const btnAll = document.getElementById("btnMarcarTodasLeidas");
        if (btnAll) {
            btnAll.addEventListener("click", (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.markAllAsRead();
            });
        }

        const btnAllPanel = document.getElementById("btnMarcarTodasLeidasPanel");
        if (btnAllPanel) {
            btnAllPanel.addEventListener("click", (e) => {
                e.preventDefault();
                this.markAllAsRead();
            });
        }

        document.addEventListener("click", (e) => {
            const markBtn = e.target.closest(".js-mark-notif-read");
            if (markBtn) {
                e.preventDefault();
                this.markAsRead(markBtn.dataset.notifId);
                return;
            }

            const itemLink = e.target.closest(
                ".caja-notif-item, .js-notif-read-link"
            );
            if (itemLink && itemLink.dataset.notifId) {
                this.markAsRead(itemLink.dataset.notifId);
            }
        });
    }

    closeEventSource() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
    }

    destroy() {
        window.clearTimeout(this.bootstrapTimer);
        this.closeEventSource();
        this.stopPollingFallback();
        if (this.localChannel) {
            this.localChannel.close();
            this.localChannel = null;
        }
    }
}

document.addEventListener("DOMContentLoaded", () => {
    if (!window.CAJA_REALTIME_CONFIG) {
        return;
    }

    const client = new AppRealtimeClient(window.CAJA_REALTIME_CONFIG);
    window.CajaRealtime = client;
    window.AppRealtime = client;
    client.init();
});

import axios from "axios";

const getConfig = () => {
    if (!window.POS_CONFIG) {
        console.warn("POS_CONFIG no encontrado");
        return null;
    }
    return window.POS_CONFIG;
};

const config = getConfig();

if (config) {
    const {
        pedidoEstado,
        pedidoId,
        mesaId,
        csrfToken,
        pollInterval,
        shouldPoll,
        routes,
        lang,
    } = config;

    const $ = window.$ || window.jQuery;

    let reloadTimer = null;
    let submitting = false;
    window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        submitting = false;
        reloadTimer = null;
    });

    const Utils = {
        showToast(message, type = "info") {
            if (mobile.matches && type === "success") return;
            if (window.showToast) {
                window.showToast(message, type);
            } else {
                console.log(`[${type.toUpperCase()}] ${message}`);
            }
        },
        async confirmAction(message) {
            if (window.customConfirm) {
                return window.customConfirm(message);
            }
            return confirm(message);
        },
        reloadPage(delay = 300) {
            if (submitting || reloadTimer !== null) return;
            reloadTimer = setTimeout(() => window.location.reload(), delay);
        },
        handleApiError(error) {
            const message =
                error.response?.data?.message ||
                error.response?.data?.error ||
                error.message ||
                lang.operationError;
            this.showToast(message, "error");
        },
        async apiCall(url, data = null, method = "POST") {
            const refreshCart = mobile.matches && method !== "GET";
            if (refreshCart && cart.inert) throw new Error(lang.operationError);
            if (refreshCart) cart.inert = true;
            try {
                const configAxios = {
                    headers: refreshCart ? { "X-POS-Cart": "html" } : {},
                    method,
                    url,
                };
                if (method.toUpperCase() === "GET") {
                    configAxios.params = data || {};
                } else if (data instanceof FormData) {
                    configAxios.data = data;
                    configAxios.data.append("_token", csrfToken);
                } else {
                    configAxios.data = {
                        ...data,
                        _token: csrfToken,
                    };
                }
                const response = await axios(configAxios);
                if (response.data?.success) {
                    return response.data;
                }
                throw new Error(response.data?.error || lang.operationError);
            } catch (error) {
                this.handleApiError(error);
                throw error;
            } finally {
                if (refreshCart) cart.inert = false;
            }
        },
        buildRoute(template, id) {
            return template.replace(":id", id);
        },
    };

    const ProductFilter = {
        currentCategory: "all",
        searchInput: null,
        categoryButtons: [],
        init() {
            this.searchInput = document.getElementById("searchProduct");
            this.categoryButtons = Array.from(
                document.querySelectorAll(".js-category-filter")
            );

            this.categoryButtons.forEach((btn) => {
                btn.addEventListener("click", () => {
                    this.categoryButtons.forEach((button) =>
                        button.classList.toggle("active", button === btn)
                    );
                    this.currentCategory = String(btn.dataset.category);
                    this.applyFilters();
                });
            });

            if (this.searchInput) {
                this.searchInput.addEventListener("input", () =>
                    this.applyFilters()
                );
            }

            this.applyFilters();
        },
        applyFilters() {
            const searchTerm = (this.searchInput?.value || "")
                .toLowerCase()
                .trim();
            const items = Array.from(
                document.querySelectorAll(".product-item")
            );

            items.forEach((item) => {
                const category = String(item.dataset.category);
                const matchesCategory =
                    this.currentCategory === "all" ||
                    category === this.currentCategory;
                const matchesSearch =
                    !searchTerm ||
                    (item.dataset.name || "")
                        .toLowerCase()
                        .includes(searchTerm);
                item.style.display = matchesCategory && matchesSearch ? "" : "none";
            });
        },
    };

    const ProductManager = {
        init() {
            this.cards = Array.from(
                document.querySelectorAll(".js-product-card")
            );
            this.form = document.getElementById("formAgregarProducto");
            this.modal = document.getElementById("modalAgregarProducto");

            this.cards.forEach((card) => {
                card.addEventListener("click", (event) => {
                    if (event.detail > 1) return;
                    this.addProductDirect(card, event);
                });
                card.addEventListener("dblclick", (event) => {
                    event.preventDefault();
                    this.openModal(card);
                });
            });

            if (this.form) {
                this.form.addEventListener("submit", (e) =>
                    this.handleSubmit(e)
                );
                this.form.action = routes.agregarProducto;
            }
        },
        async addProductDirect(card, event) {
            if (!card || card.classList.contains("processing")) return;
            card.classList.add("processing");
            card.style.cssText =
                "opacity:0.5;pointer-events:none;transition:opacity 0.2s";
            try {
                const result = await Utils.apiCall(routes.agregarProducto, {
                    producto_id: card.dataset.productoId,
                    cantidad: 1,
                    observaciones: null,
                });
                Utils.showToast(
                    result.message || lang.productAddedSuccessfully,
                    "success"
                );
                updateCart(result);
                return true;
            } catch (error) {
                return false;
            } finally {
                card.classList.remove("processing");
                card.style.cssText = "";
            }
        },
        openModal(card) {
            if (!this.form || !this.modal) return;
            this.form.reset();
            document.getElementById("modalProductoId").value =
                card.dataset.productoId;
            document.getElementById("modalProductoNombre").value =
                card.dataset.productoNombre;
            document.getElementById("modalCantidad").value = 1;
            if ($) {
                $(this.modal).modal("show");
            }
        },
        async handleSubmit(event) {
            event.preventDefault();
            const submitBtn = this.form.querySelector('button[type="submit"]');
            const originalHTML = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML =
                '<i class="fas fa-spinner fa-spin mr-1"></i> ' + lang.adding;
            try {
                const result = await Utils.apiCall(
                    this.form.action,
                    new FormData(this.form)
                );
                if ($) {
                    $(this.modal).modal("hide");
                }
                Utils.showToast(
                    result.message || lang.productAddedSuccessfully,
                    "success"
                );
                updateCart(result, 500);
            } catch (error) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
            }
        },
    };

    const ItemEditor = {
        init() {
            document.querySelectorAll(".btn-editar-item").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const detalleId = btn.dataset.detalleId;
                    const panel = document.querySelector(
                        `tr[data-detalle-id="${detalleId}"] [data-item-edit="${detalleId}"]`
                    );
                    if (!panel) return;
                    document
                        .querySelectorAll(".item-edit-panel")
                        .forEach((p) => {
                            if (p !== panel) p.style.display = "none";
                        });
                    panel.style.display =
                        panel.style.display === "block" ? "none" : "block";
                });
            });

            document.querySelectorAll(".btn-cancelar-item").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const panel = btn.closest(".item-edit-panel");
                    if (panel) {
                        panel.style.display = "none";
                        const field = panel.querySelector("textarea");
                        field.value = field.defaultValue;
                    }
                });
            });

            document.querySelectorAll(".btn-guardar-item").forEach((btn) => {
                btn.addEventListener("click", () =>
                    this.saveItem(btn.closest(".item-edit-panel"))
                );
            });
        },
        async saveItem(panel) {
            if (!panel) return;
            const detalleId = panel.dataset.itemEdit;
            const formData = new FormData();
            const observaciones = panel.querySelector(".observaciones-edit");
            formData.append(
                "observaciones",
                observaciones ? observaciones.value : ""
            );
            const descInput = panel.querySelector(".descuento-edit");
            if (descInput && descInput.value) {
                formData.append("descuento", descInput.value);
                formData.append("motivo", "");
            }
            const saveBtn = panel.querySelector(".btn-guardar-item");
            const cancelBtn = panel.querySelector(".btn-cancelar-item");
            saveBtn.disabled = cancelBtn.disabled = true;
            try {
                const routeUrl = Utils.buildRoute(
                    routes.actualizarDetalle,
                    detalleId
                );
                const result = await Utils.apiCall(routeUrl, formData);
                panel.style.display = "none";
                Utils.showToast(
                    result.message || lang.detailUpdatedSuccessfully,
                    "success"
                );
                updateCart(result);
            } catch (error) {
                saveBtn.disabled = cancelBtn.disabled = false;
            }
        },
    };

    const DiscountManager = {
        modal: document.getElementById("modalDescuentoLinea"),
        form: document.getElementById("formDescuentoLinea"),
        init() {
            if (!this.modal || !this.form) return;
            cart.addEventListener("click", event => {
                const button = event.target.closest(".js-discount-btn");
                if (button) this.showModal(button.dataset.detalleId);
            });
            const descInput = document.getElementById("modalDescuentoMonto");
            if (descInput) {
                descInput.addEventListener("input", () =>
                    this.updateSubtotalDisplay()
                );
            }
            this.form.addEventListener("submit", (e) => this.handleSubmit(e));
        },
        async showModal(detalleId) {
            try {
                const url = Utils.buildRoute(routes.obtenerDetalle, detalleId);
                const result = await Utils.apiCall(url, null, "GET");
                const detalle = result.detalle;
                document.getElementById("modalDetalleId").value = detalleId;
                document.getElementById("modalSubtotal").value =
                    config.currencySymbol + detalle.subtotal;
                document.getElementById("maxDescuento").textContent =
                    detalle.max_descuento;
                const descInput = document.getElementById(
                    "modalDescuentoMonto"
                );
                descInput.value = detalle.descuento;
                descInput.max = detalle.max_descuento.replace(",", "");
                document.getElementById("modalMotivoDescuento").value = "";
                this.form.action = result.rutas.aplicar_descuento;
                document.getElementById("subtotalConDescuento").textContent =
                    detalle.subtotal_con_descuento;
                if ($) {
                    $(this.modal).modal("show");
                }
            } catch (error) {
                // handled by Utils
            }
        },
        updateSubtotalDisplay() {
            const subtotalEl = document.getElementById("modalSubtotal");
            const descuentoEl = document.getElementById("modalDescuentoMonto");
            const resultEl = document.getElementById("subtotalConDescuento");
            if (!subtotalEl || !descuentoEl || !resultEl) return;
            const subtotal =
                parseFloat(subtotalEl.value.replace(/[^0-9.]/g, "")) || 0;
            const descuento = parseFloat(descuentoEl.value) || 0;
            resultEl.textContent = Math.max(0, subtotal - descuento).toFixed(2);
        },
        async handleSubmit(event) {
            event.preventDefault();
            const submitBtn = this.form.querySelector("button[type='submit']");
            const originalHTML = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML =
                '<i class="fas fa-spinner fa-spin mr-1"></i> ' + lang.applying;
            try {
                const result = await Utils.apiCall(
                    this.form.action,
                    new FormData(this.form)
                );
                if ($) {
                    $(this.modal).modal("hide");
                }
                Utils.showToast(
                    result.message || lang.discountAppliedSuccessfully,
                    "success"
                );
                updateCart(result);
            } catch (error) {
                // apiCall already reported the error.
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
            }
        },
    };

    const ProductRemover = {
        init() {
            document.querySelectorAll(".js-remove-product").forEach((btn) => {
                btn.addEventListener("click", () =>
                    this.remove(btn.dataset.detalleId)
                );
            });
        },
        async remove(detalleId) {
            if (!(await Utils.confirmAction(lang.deleteProductConfirm))) {
                return;
            }
            try {
                const url = Utils.buildRoute(
                    routes.eliminarProducto,
                    detalleId
                );
                const result = await Utils.apiCall(url);
                Utils.showToast(
                    result.message || lang.productDeletedSuccessfully,
                    "success"
                );
                updateCart(result);
            } catch (error) {
                // handled
            }
        },
    };

    const QuantityManager = {
        init() {
            document.querySelectorAll(".cantidad-input").forEach((input) => {
                input.dataset.originalValue = input.value;
                input.addEventListener("change", () =>
                    this.updateQuantity(input)
                );

            });

            document.querySelectorAll(".pos-stepper-btn").forEach((btn) => {
                btn.addEventListener("click", (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const stepper = btn.closest(".pos-stepper");
                    const input = stepper ? stepper.querySelector(".cantidad-input") : null;
                    if (!input || input.disabled) return;
                    const isPlus = btn.classList.contains("pos-stepper-plus");
                    let val = parseFloat(input.value) || 0;
                    if (!isPlus && val <= 1) return;
                    val = isPlus ? val + 1 : val - 1;
                    input.value = val;
                    input.dispatchEvent(new Event("change"));
                });
            });
        },
        async updateQuantity(input) {
            const detalleId = input.dataset.detalleId;
            const cantidad = input.value;
            input.disabled = true;
            try {
                const url = Utils.buildRoute(
                    routes.actualizarCantidad,
                    detalleId
                );
                const result = await Utils.apiCall(url, { cantidad });
                input.dataset.originalValue = cantidad;
                Utils.showToast(
                    result.message || lang.quantityUpdated,
                    "success"
                );
                updateCart(result, 500);
            } catch (error) {
                input.value = input.dataset.originalValue;
            } finally {
                input.disabled = false;
            }
        },
    };

    const StatusPoller = {
        intervalId: null,
        init() {
            if (!shouldPoll) return;
            this.start();
            window.addEventListener("beforeunload", () => this.stop());
        },
        start() {
            this.intervalId = setInterval(
                () => this.checkStatus(),
                pollInterval
            );
        },
        async checkStatus() {
            try {
                const result = await Utils.apiCall(routes.estado, null, "GET");
                const nuevoEstado = result.pedido?.estado;
                if (nuevoEstado && nuevoEstado !== pedidoEstado) {
                    try {
                        const channel = new BroadcastChannel("mesas-update");
                        channel.postMessage({
                            mesa_id: mesaId,
                            pedido_id: pedidoId,
                            estado: nuevoEstado,
                        });
                        channel.close();
                    } catch (error) {
                        console.warn(`${lang.broadcastUnavailable}:`, error);
                    }
                    Utils.reloadPage(0);
                }
            } catch (error) {
                console.error(`${lang.statusCheckError}:`, error);
            }
        },
        stop() {
            if (this.intervalId) {
                clearInterval(this.intervalId);
                this.intervalId = null;
            }
        },
    };

    const mobile = window.matchMedia("(max-width: 767px)");
    const lookup = document.getElementById("posLookup");
    const matches = document.getElementById("posMatches");
    const cart = document.getElementById("posCartCol");

    function closeMatches() {
        if (!lookup) return;
        matches.hidden = true;
        lookup.setAttribute("aria-expanded", "false");
    }

    function initLookup() {
        if (!lookup) return;
        const viewport = window.visualViewport;
        if (viewport) {
            const resize = () => {
                matches.style.setProperty("--available-height", viewport.height + "px");
            };
            viewport.addEventListener("resize", resize);
            resize();
        }
        const normalize = text => text.normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();
        const products = ProductManager.cards.map(card => ({
            card, name: normalize(card.dataset.productoNombre),
        }));

        function search() {
            const query = normalize(lookup.value.trim());
            if (!query || !mobile.matches) return closeMatches();
            const rows = document.createDocumentFragment();
            for (const { card, name } of products) {
                if (!name.includes(query)) continue;
                const row = document.createElement("button");
                row.type = "button";
                row.disabled = card.dataset.sinStock === "1";
                const thumb = card.querySelector(".product-image").cloneNode(true);
                thumb.className = "pos-thumb";
                const label = document.createElement("span");
                label.textContent = card.dataset.productoNombre;
                const price = document.createElement("strong");
                price.textContent = row.disabled
                    ? card.querySelector(".badge-danger").textContent.trim()
                    : config.currencySymbol + Number(card.dataset.productoPrecio).toFixed(2);
                row.append(thumb, label, price);
                const image = thumb.querySelector("img");
                if (image) {
                    image.alt = "";
                    image.loading = "lazy";
                }
                row.addEventListener("click", async () => {
                    if (cart.inert) return;
                    closeMatches();
                    const previous = lookup.value;
                    lookup.value = "";
                    lookup.blur();
                    const added = await ProductManager.addProductDirect(card);
                    if (!added && !lookup.value) lookup.value = previous;
                });
                rows.append(row);
            }
            if (!rows.childElementCount) {
                const empty = document.createElement("div");
                empty.className = "p-3 text-muted";
                empty.textContent = lang.noProductsFound;
                rows.append(empty);
            }
            matches.replaceChildren(rows);
            matches.hidden = false;
            matches.scrollTop = 0;
            lookup.setAttribute("aria-expanded", "true");
        }
        lookup.addEventListener("input", search);
        lookup.addEventListener("focus", search);
        lookup.closest(".pos-lookup").addEventListener("keydown", e => {
            if (e.key === "Escape") {
                lookup.focus();
                closeMatches();
            }
            if (e.target === lookup && e.key === "ArrowDown" && !matches.hidden) matches.querySelector("button:enabled")?.focus();
        });
        document.addEventListener("pointerdown", e => {
            if (!e.target.closest(".pos-lookup")) closeMatches();
        });
        lookup.closest(".pos-lookup").addEventListener("focusout", e => {
            if (e.relatedTarget && !e.currentTarget.contains(e.relatedTarget)) closeMatches();
        });
        mobile.addEventListener("change", closeMatches);
    }

    function updateCart(result, delay) {
        if (!result.pedido?.cart_html) return Utils.reloadPage(delay);
        const panel = document.getElementById("cartPanel");
        const scroll = panel.scrollTop;
        cart.querySelector(".card-footer").remove();
        panel.outerHTML = result.pedido.cart_html;
        document.getElementById("cartPanel").scrollTop = scroll;
        document.querySelector(".pos-total-text").textContent = config.currencySymbol + result.pedido.total;
        ItemEditor.init();
        ProductRemover.init();
        QuantityManager.init();
        LocalRealtimeHint.init();
        const item = cart.querySelector('tr[data-detalle-id="' + result.detalle?.id + '"]');
        if (item) {
            item.scrollIntoView({ block: "nearest" });
            item.classList.add("pos-added");
        }
    }

    const LocalRealtimeHint = {
        notify(accion) {
            submitting = true;
            clearTimeout(reloadTimer);
            reloadTimer = null;
            if (typeof window.BroadcastChannel === "undefined") return;
            try {
                const channel = new BroadcastChannel("mesas-update");
                channel.postMessage({
                    mesa_id: mesaId,
                    pedido_id: pedidoId,
                    accion,
                    force_sync: true,
                });
                channel.close();
            } catch (_error) {
                // BroadcastChannel es opcional; el servidor garantiza entrega cross-device
            }
        },
        init() {
            const formEnviar = document.getElementById("formEnviarCocina");
            if (formEnviar) {
                formEnviar.addEventListener("submit", () => {
                    this.notify("comanda_generada");
                });
            }
            document
                .querySelectorAll('form[action*="solicitar-cuenta"]')
                .forEach((form) => {
                    form.addEventListener("submit", () => {
                        this.notify("cuenta_solicitada");
                    });
                });
        },
    };

    const RealtimePosSync = {
        estadoMeta: {
            listo: { cls: "badge-success", icon: "fa-check-circle", text: "Listo" },
            preparando: { cls: "badge-warning", icon: "fa-fire", text: "Preparando" },
            pendiente: { cls: "badge-info", icon: "fa-clock", text: "Enviado" },
        },
        init() {
            window.addEventListener("app:realtime", (customEvent) => {
                const evento = customEvent.detail?.evento;
                if (!evento) return;

                if (evento.tipo === "caja_cerrada") {
                    Utils.showToast(lang.cashClosed || "La caja ha sido cerrada.", "warning");
                    Utils.reloadPage(900);
                    return;
                }

                if (Number(evento.pedido_id) !== Number(pedidoId)) {
                    return;
                }

                const pedido = evento.payload?.pedido;
                if (pedido) {
                    const headerBadge = document.querySelector(".pos-header-badge .badge");
                    if (headerBadge && pedido.estado_formateado) {
                        headerBadge.textContent = pedido.estado_formateado;
                        headerBadge.className = `badge badge-${pedido.badge_class || "info"} badge-lg px-2 px-md-3 py-2`;
                    }

                    if (pedido.total !== undefined) {
                        const formatted = `${config.currencySymbol}${parseFloat(pedido.total).toFixed(2)}`;
                        const totalHeader = document.querySelector(".pos-total-text");
                        const totalMobile = document.querySelector(".pos-mobile-cart-total");
                        if (totalHeader) totalHeader.textContent = formatted;
                        if (totalMobile) totalMobile.textContent = formatted;
                    }

                    if (Array.isArray(pedido.detalles)) {
                        pedido.detalles.forEach((det) => {
                            const badge = document.querySelector(
                                `.js-pos-detalle-estado[data-pos-detalle-estado="${det.id}"]`
                            );
                            if (badge && this.estadoMeta[det.estado]) {
                                const m = this.estadoMeta[det.estado];
                                badge.className = `badge ${m.cls} badge-sm mt-1 js-pos-detalle-estado`;
                                badge.innerHTML = `<i class="fas ${m.icon} mr-1"></i>${m.text}`;
                            }
                        });
                    }
                }

                const terminal = ["pago_completado", "pedido_cancelado"].includes(evento.tipo);
                const cambioEstado = pedido?.estado
                    ? pedido.estado !== pedidoEstado
                    : ["pedido_listo", "cuenta_solicitada"].includes(evento.tipo);
                if (terminal || cambioEstado) {
                    Utils.reloadPage(400);
                }
            });
        },
    };

    const initPosPage = () => {
        ProductFilter.init();
        ProductManager.init();
        ItemEditor.init();
        DiscountManager.init();
        ProductRemover.init();
        QuantityManager.init();
        StatusPoller.init();
        initLookup();
        LocalRealtimeHint.init();
        RealtimePosSync.init();
    };

    document.addEventListener("DOMContentLoaded", initPosPage);
}

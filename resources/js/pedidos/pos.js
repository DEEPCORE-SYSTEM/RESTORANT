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
            try {
                const configAxios = {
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

            window.addEventListener("resize", () => {
                clearTimeout(this.resizeTimeout);
                this.resizeTimeout = setTimeout(() => this.applyFilters(), 250);
            });

            this.applyFilters();
        },
        isMobile() {
            return window.innerWidth < 768;
        },
        applyFilters() {
            const searchTerm = (this.searchInput?.value || "")
                .toLowerCase()
                .trim();
            const isMobile = this.isMobile();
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
                const shouldShow =
                    matchesCategory &&
                    (matchesSearch || (isMobile && !searchTerm));

                item.style.display = shouldShow ? "" : "none";
            });

            if (isMobile) {
                this.renderMobileMessages(searchTerm, items);
            } else {
                this.hideMobileMessages();
            }
        },
        renderMobileMessages(searchTerm, items) {
            const productGrid = document.getElementById("productGrid");
            if (!productGrid) return;

            const hasResults = items.some(
                (item) => item.style.display !== "none"
            );

            let messageEl = document.getElementById("mobile-search-message");
            let noResultsEl = document.getElementById("mobile-no-results");

            if (messageEl) messageEl.style.display = "none";

            if (searchTerm && !hasResults) {
                if (!noResultsEl) {
                    noResultsEl = document.createElement("div");
                    noResultsEl.id = "mobile-no-results";
                    noResultsEl.className = "col-12 text-center py-5";
                    productGrid.appendChild(noResultsEl);
                }
                noResultsEl.innerHTML = `
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <p class="text-muted">${lang.noProductsFound}</p>
                `;
                noResultsEl.style.display = "";
            } else if (noResultsEl) {
                noResultsEl.style.display = "none";
            }
        },
        hideMobileMessages() {
            const ids = ["mobile-search-message", "mobile-no-results"];
            ids.forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.style.display = "none";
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
                Utils.reloadPage();
            } catch (error) {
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
                Utils.reloadPage(500);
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
                        Utils.reloadPage();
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
                Utils.reloadPage();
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
            document.querySelectorAll(".js-discount-btn").forEach((btn) => {
                btn.addEventListener("click", () =>
                    this.showModal(btn.dataset.detalleId)
                );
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
                Utils.reloadPage();
            } catch (error) {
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
                Utils.reloadPage();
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
                input.addEventListener("blur", () => {
                    if (input.value !== input.dataset.originalValue) {
                        input.dispatchEvent(new Event("change"));
                    }
                });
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
                    val = isPlus ? val + 1 : Math.max(0, val - 1);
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
                Utils.reloadPage(500);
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

    const MobileCartDrawer = {
        init() {
            const mobileBar = document.getElementById("posMobileCartBar");
            const cartCol = document.getElementById("posCartCol");
            const closeBtn = document.getElementById("posCloseMobileCart");

            if (mobileBar && cartCol) {
                mobileBar.addEventListener("click", () => {
                    cartCol.classList.add("pos-cart-mobile-active");
                    document.body.classList.add("pos-drawer-open");
                });
            }

            if (closeBtn && cartCol) {
                closeBtn.addEventListener("click", (e) => {
                    e.stopPropagation();
                    cartCol.classList.remove("pos-cart-mobile-active");
                    document.body.classList.remove("pos-drawer-open");
                });
            }
        },
    };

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
                    Utils.showToast("La caja ha sido cerrada.", "warning");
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
        MobileCartDrawer.init();
        LocalRealtimeHint.init();
        RealtimePosSync.init();
    };

    document.addEventListener("DOMContentLoaded", initPosPage);
}

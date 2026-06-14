/**
 * Auto-submit AJAX para filtros (reemplazo completo de Livewire wire:model.live)
 *
 * Carga la tabla vía AJAX sin recargar toda la página (como Livewire)
 *
 * Uso:
 * 1. Añadir id="filtrosForm" al formulario
 * 2. Añadir id="tablaContainer" al div que contiene la tabla y paginación
 * 3. Añadir class="auto-submit" a inputs/selects
 * 4. Inputs de texto: debounce de 500ms
 * 5. Selects: submit inmediato
 */
(function () {
    "use strict";

    function initAutoSubmit() {
        const form = document.getElementById("filtrosForm");
        const tablaContainer = document.getElementById("tablaContainer");

        if (!form) {
            console.warn(
                '[Auto-submit] No se encontró el formulario con id="filtrosForm"'
            );
            return;
        }

        console.log("[Auto-submit] Inicializando filtros AJAX automáticos...");

        // Para los selects: submit inmediato al cambiar
        const selects = form.querySelectorAll("select.auto-submit");
        console.log(`[Auto-submit] Encontrados ${selects.length} selects`);

        selects.forEach((select) => {
            select.addEventListener("change", function () {
                console.log(
                    `[Auto-submit] Select cambiado: ${this.name} = ${this.value}`
                );
                realizarBusqueda();
            });
        });

        // Para inputs de texto: debounce de 500ms
        const textInputs = form.querySelectorAll(
            'input[type="text"].auto-submit, input[type="search"].auto-submit, input.auto-submit:not([type])'
        );
        console.log(
            `[Auto-submit] Encontrados ${textInputs.length} inputs de texto`
        );

        let searchTimeout = null;

        textInputs.forEach((input) => {
            input.addEventListener("input", function () {
                if (searchTimeout) clearTimeout(searchTimeout);

                const value = this.value;
                console.log(`[Auto-submit] Escribiendo: "${value}"...`);

                searchTimeout = setTimeout(() => {
                    console.log(`[Auto-submit] ✓ Buscando...`);
                    realizarBusqueda();
                }, 300); // 300ms = más rápido (era 500ms)
            });
        });

        function realizarBusqueda() {
            if (!tablaContainer) {
                // Si no hay contenedor AJAX, hacer submit normal (fallback)
                console.log("[Auto-submit] Sin AJAX, recargando página...");
                form.submit();
                return;
            }

            // Obtener URL con parámetros del formulario
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            const url = form.action + "?" + params.toString();

            console.log(`[Auto-submit] Cargando vía AJAX...`);

            // Indicador visual de carga
            tablaContainer.style.opacity = "0.6";
            tablaContainer.style.pointerEvents = "none";

            // Realizar petición AJAX
            fetch(url, {
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                },
            })
                .then((response) => response.text())
                .then((html) => {
                    // Parsear el HTML de respuesta
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, "text/html");

                    // Extraer el nuevo contenido de la tabla
                    const nuevoContainer = doc.getElementById("tablaContainer");

                    if (nuevoContainer && tablaContainer) {
                        tablaContainer.innerHTML = nuevoContainer.innerHTML;
                        console.log(
                            "[Auto-submit] ✓ Tabla actualizada sin recargar"
                        );
                    } else {
                        console.warn(
                            "[Auto-submit] No se encontró #tablaContainer en la respuesta"
                        );
                    }

                    // Restaurar interacción
                    tablaContainer.style.opacity = "1";
                    tablaContainer.style.pointerEvents = "auto";

                    // Actualizar URL del navegador sin recargar
                    window.history.pushState({}, "", url);
                })
                .catch((error) => {
                    console.error("[Auto-submit] Error AJAX:", error);

                    // Si falla AJAX, hacer submit normal
                    form.submit();
                });
        }

        console.log("[Auto-submit] Filtros automáticos AJAX configurados ✓");
    }

    // Inicializar cuando el DOM esté listo
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initAutoSubmit);
    } else {
        initAutoSubmit();
    }
})();

<script>
    const baseUrl = '{{ rtrim(url('/'), '/') }}';
    const pedidoId = {{ $pedido->id }};

    // Función para esperar a que jQuery esté disponible
    function esperarJQueryYEjecutar() {
        if (typeof window.jQuery === 'undefined' && typeof window.$ === 'undefined') {
            setTimeout(esperarJQueryYEjecutar, 50);
            return;
        }

        // Asegurar que $ esté disponible globalmente
        if (typeof window.$ === 'undefined' && typeof window.jQuery !== 'undefined') {
            window.$ = window.jQuery;
        }

        // Verificar nuevamente antes de continuar
        if (typeof window.jQuery === 'undefined' && typeof window.$ === 'undefined') {
            setTimeout(esperarJQueryYEjecutar, 50);
            return;
        }

        const $ = window.jQuery || window.$;

        $(document).ready(function() {

            const ApiUtils = {
                async calcularDivisionItems(detalleIds) {
                    try {
                        const response = await axios.post(
                            '{{ route('caja.calcular-division-items', $pedido) }}', {
                                detalle_ids: detalleIds
                            }, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            }
                        );
                        return response.data;
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_division')', error);
                        throw error;
                    }
                },

                async calcularCuentaSeparada(detalleIds) {
                    try {
                        const response = await axios.post(
                            '{{ route('caja.calcular-cuenta-separada', $pedido) }}', {
                                detalle_ids: detalleIds
                            }, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            }
                        );
                        return response.data;
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_separate_account')', error);
                        throw error;
                    }
                },

                async validarDivisionItems(divisiones) {
                    try {
                        const response = await axios.post(
                            '{{ route('caja.validar-division-items', $pedido) }}', {
                                divisiones: divisiones
                            }, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            }
                        );
                        return response.data;
                    } catch (error) {
                        console.error('@lang('caja.error_validating_division_console')', error);
                        throw error;
                    }
                },

                async calcularTotalesPagos(pagos) {
                    try {
                        const response = await axios.post(
                            '{{ route('caja.calcular-totales-pagos', $pedido) }}', {
                                pagos: pagos
                            }, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            }
                        );
                        return response.data;
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_totals')', error);
                        throw error;
                    }
                },

                async calcularCambio(montoAPagar, montoRecibido) {
                    try {
                        const response = await axios.post(
                            '{{ route('caja.calcular-cambio') }}', {
                                monto_a_pagar: montoAPagar,
                                monto_recibido: montoRecibido
                            }, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                }
                            }
                        );
                        return response.data;
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_change_console')', error);
                        throw error;
                    }
                }
            };




            function inicializarSelect2Clientes() {
                if (typeof $.fn.select2 === 'undefined') {
                    console.error('@lang('caja.select2_not_available')');
                    setTimeout(inicializarSelect2Clientes, 100);
                    return;
                }

                const clienteSelect = $('#cliente_id');
                if (clienteSelect.length === 0) {
                    console.error('@lang('caja.element_not_found')');
                    return;
                }


                if (clienteSelect.hasClass('select2-hidden-accessible')) {
                    clienteSelect.select2('destroy');
                }

                const buscarUrl = '{{ url('/clientes/buscar') }}';
                console.log('@lang('caja.initializing_select2')');
                console.log('@lang('caja.search_url')', buscarUrl);

                clienteSelect.select2({
                    theme: 'bootstrap4',
                    placeholder: '{{ __('caja.search_client_placeholder') }}',
                    allowClear: true,
                    minimumInputLength: 1,
                    ajax: {
                        url: buscarUrl,
                        type: 'GET',
                        dataType: 'json',
                        delay: 0,
                        data: function(params) {
                            const tipoDocumento = $('input[name="tipo_documento"]:checked').val();
                            console.log('@lang('caja.searching_clients')', params.term);
                            return {
                                q: params.term || '',
                                page: params.page || 1,
                                tipo_documento: tipoDocumento ||
                                    'boleta' // Filtrar por tipo de documento
                            };
                        },
                        processResults: function(data) {
                            console.log('@lang('caja.response_received')', data);
                            if (!data || !data.results) {
                                console.warn('@lang('caja.no_results')');
                                return {
                                    results: [],
                                    pagination: {
                                        more: false
                                    }
                                };
                            }

                            // Filtrar resultados según el tipo de documento seleccionado
                            const tipoDocumento = $('input[name="tipo_documento"]:checked').val();
                            let resultadosFiltrados = data.results;

                            if (tipoDocumento === 'boleta') {
                                // Solo DNI (8 dígitos)
                                resultadosFiltrados = data.results.filter(function(item) {
                                    const numDoc = String(item.numero_documento || '')
                                        .replace(
                                            /\D/g, '');
                                    return numDoc.length === 8;
                                });
                            } else if (tipoDocumento === 'factura') {
                                // Solo RUC (11 dígitos)
                                resultadosFiltrados = data.results.filter(function(item) {
                                    const numDoc = String(item.numero_documento || '')
                                        .replace(
                                            /\D/g, '');
                                    return numDoc.length === 11;
                                });
                            }

                            console.log('@lang('caja.results_found')', resultadosFiltrados.length);
                            return {
                                results: resultadosFiltrados,
                                pagination: {
                                    more: data.pagination && data.pagination.more === true
                                }
                            };
                        },
                        error: function(xhr, status, error) {
                            console.error('@lang('caja.error_searching_clients')');
                            console.error('@lang('caja.error_console')', error);
                            console.error('@lang('caja.status_label')', status);
                            console.error('@lang('caja.status_code')', xhr.status);
                            console.error('@lang('caja.response_label')', xhr.responseText);
                            console.error('@lang('caja.requested_url')', buscarUrl);
                        },
                        cache: false
                    },
                    language: {
                        inputTooShort: function() {
                            return @json(__('caja.type_at_least_one_character'));
                        },
                        searching: function() {
                            return "@lang('caja.searching')";
                        },
                        noResults: function() {
                            return "@lang('caja.no_clients_found')";
                        }
                    }
                });

                console.log('@lang('caja.select2_initialized')');
            }



            setTimeout(function() {
                inicializarSelect2Clientes();
            }, 500);


            $('.select2').not('#cliente_id').each(function() {
                if (!$(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2({
                        theme: 'bootstrap4'
                    }).on('select2:open', function() {

                        const select2 = $(this).data('select2');
                        if (select2 && select2.$container) {
                            select2.$container.removeAttr('aria-hidden');
                            if (select2.$dropdown) {
                                select2.$dropdown.removeAttr('aria-hidden');
                            }
                        }
                    }).on('select2:close', function() {

                        const select2 = $(this).data('select2');
                        if (select2 && select2.$container) {
                            setTimeout(function() {
                                const container = select2.$container;
                                if (!container.find('.select2-selection').is(
                                        ':focus') &&
                                    !container.find('.select2-search__field').is(
                                        ':focus') &&
                                    (!document.activeElement || !container[0].contains(
                                        document.activeElement))) {
                                    container.attr('aria-hidden', 'true');
                                }
                            }, 150);
                        }
                    });
                }
            });



            $(document).on('focusin',
                '.select2-container, .select2-dropdown, .select2-selection, .select2-search__field',
                function() {

                    const container = $(this).closest('.select2-container, .select2-dropdown');
                    if (container.length) {
                        container.removeAttr('aria-hidden');
                    }
                });


            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName ===
                        'aria-hidden') {
                        const target = mutation.target;
                        const $target = $(target);

                        if ($target.hasClass('select2-container') || $target.hasClass(
                                'select2-dropdown')) {

                            if ($target.hasClass('select2-container--open') ||
                                $target.find('.select2-selection').is(':focus') ||
                                $target.find('.select2-search__field').is(':focus') ||
                                (document.activeElement && target.contains && target.contains(
                                    document.activeElement))) {

                                requestAnimationFrame(function() {
                                    $target.removeAttr('aria-hidden');
                                });
                            }
                        }
                    }
                });
            });


            function observarSelect2Containers() {
                $('.select2-container, .select2-dropdown').each(function() {
                    if (!this._select2AccessibilityObserved) {
                        observer.observe(this, {
                            attributes: true,
                            attributeFilter: ['aria-hidden']
                        });
                        this._select2AccessibilityObserved = true;
                    }
                });
            }


            observarSelect2Containers();


            $(document).on('DOMNodeInserted', function(e) {
                const $target = $(e.target);
                if ($target.hasClass('select2-container') || $target.hasClass('select2-dropdown') ||
                    $target.find('.select2-container, .select2-dropdown').length) {
                    setTimeout(observarSelect2Containers, 100);
                }
            });


            $(document).on('select2:open', function() {
                setTimeout(observarSelect2Containers, 50);
            });



            // Bandera para evitar recursión infinita
            let actualizandoValidacion = false;

            function actualizarValidacionCliente() {
                // Prevenir recursión infinita
                if (actualizandoValidacion) {
                    return;
                }
                actualizandoValidacion = true;

                const tipoDocumento = $('input[name="tipo_documento"]:checked').val();
                const clienteSelect = $('#cliente_id');
                const clienteAviso = $('#cliente_aviso');
                const clienteRequerido = $('#cliente_requerido');

                if (tipoDocumento === 'factura') {
                    clienteAviso.show();
                    clienteRequerido.show();
                    if (!clienteSelect.val()) {
                        clienteSelect.addClass('border-warning');
                    } else {
                        clienteSelect.removeClass('border-warning');
                    }
                } else {
                    clienteAviso.hide();
                    clienteRequerido.hide();
                    clienteSelect.removeClass('border-warning');
                }

                // Reinicializar Select2 con el nuevo filtro solo si es necesario
                if (clienteSelect.hasClass('select2-hidden-accessible')) {
                    const valorActual = clienteSelect.val();
                    const clienteText = clienteSelect.find('option:selected').text();

                    // Verificar si el cliente actual es válido para el nuevo tipo de documento
                    let clienteValido = true;
                    if (valorActual && clienteText) {
                        const numDocMatch = clienteText.match(/\(([^)]+)\)/);
                        if (numDocMatch) {
                            const numDoc = numDocMatch[1].replace(/\D/g, '');
                            if ((tipoDocumento === 'boleta' && numDoc.length !== 8) ||
                                (tipoDocumento === 'factura' && numDoc.length !== 11)) {
                                clienteValido = false;
                            }
                        }
                    }

                    // Solo reinicializar si el cliente no es válido
                    if (!clienteValido && valorActual) {
                        // Desactivar eventos temporalmente para evitar recursión
                        clienteSelect.off('change.validacion');
                        clienteSelect.select2('destroy');
                        clienteSelect.val(null);

                        if (window.showToast) {
                            window.showToast(@json(__('caja.selected_client_invalid_for_doc')),
                                'warning');
                        }

                        // Reinicializar Select2
                        inicializarSelect2Clientes();

                        // Reactivar eventos después de un breve delay
                        setTimeout(function() {
                            // Volver a registrar el evento change
                            $('#cliente_id').off('change.validacion').on('change.validacion',
                                function() {
                                    if (!actualizandoValidacion) {
                                        actualizarValidacionCliente();
                                    }
                                });
                            actualizandoValidacion = false;
                        }, 300);
                    } else {
                        // No necesitamos reinicializar, solo actualizar el filtro
                        actualizandoValidacion = false;
                    }
                } else {
                    actualizandoValidacion = false;
                }
            }


            $('input[name="tipo_documento"]').on('change', function() {
                actualizarValidacionCliente();
            });


            $('#cliente_id').on('change.validacion', function() {
                if (!actualizandoValidacion) {
                    actualizarValidacionCliente();
                }
            });

            // ========== MODAL AGREGAR CLIENTE ==========
            // Toggle campos persona/empresa en el modal
            function toggleModalFields() {
                const tipoDoc = $('#modal_tipo_documento').val();
                if (tipoDoc === 'ruc') {
                    $('#modal_persona_fields').hide();
                    $('#modal_empresa_fields').show();
                    $('#modal_razon_social').prop('required', true).attr('required', 'required');
                    $('#modal_nombre_persona').prop('required', false).removeAttr('required').val('');
                } else {
                    $('#modal_persona_fields').show();
                    $('#modal_empresa_fields').hide();
                    $('#modal_razon_social').prop('required', false).removeAttr('required').val('');
                    $('#modal_nombre_persona').prop('required', true).attr('required', 'required');
                    // Ocultar y limpiar campos SUNAT cuando no es RUC
                    $('#modal_campos_sunat').hide();
                    $('#modal_estado, #modal_condicion, #modal_ubigeo, #modal_distrito, #modal_provincia, #modal_departamento')
                        .val('');
                }
            }

            $('#modal_tipo_documento').on('change', toggleModalFields);

            // Consultar documento en el modal
            let consultandoModal = false;

            function consultarDocumentoModal() {
                const tipoDoc = $('#modal_tipo_documento').val();
                const numeroDoc = $('#modal_numero_documento').val().trim();

                if (!numeroDoc) {
                    return;
                }

                if (tipoDoc === 'ruc' && numeroDoc.length !== 11) {
                    return;
                }
                if (tipoDoc === 'dni' && numeroDoc.length !== 8) {
                    return;
                }

                if (consultandoModal) return;
                consultandoModal = true;

                const $btn = $('#btn_consultar_modal');
                const $icon = $btn.find('i');
                $btn.prop('disabled', true);
                $icon.removeClass('fa-search').addClass('fa-spinner fa-spin');

                $.ajax({
                    url: '{{ route('clientes.consultar-documento') }}',
                    method: 'POST',
                    data: {
                        tipo_documento: tipoDoc,
                        numero_documento: numeroDoc,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success && response.data) {
                            const data = response.data;

                            if (tipoDoc === 'ruc') {
                                $('#modal_persona_fields').hide();
                                $('#modal_empresa_fields').show();
                                $('#modal_razon_social').prop('required', true);
                                $('#modal_nombre_persona').prop('required', false);

                                if (data.razon_social) {
                                    $('#modal_razon_social').val(data.razon_social);
                                }
                                if (data.nombre_comercial) {
                                    $('#modal_nombre_comercial').val(data.nombre_comercial);
                                }
                                if (data.direccion) {
                                    $('#modal_direccion').val(data.direccion);
                                }

                                // Llenar campos SUNAT
                                let hayDatosSunat = false;
                                if (data.estado) {
                                    $('#modal_estado').val(data.estado);
                                    hayDatosSunat = true;
                                }
                                if (data.condicion) {
                                    $('#modal_condicion').val(data.condicion);
                                    hayDatosSunat = true;
                                }
                                if (data.ubigeo) {
                                    $('#modal_ubigeo').val(data.ubigeo);
                                    hayDatosSunat = true;
                                }
                                if (data.distrito) {
                                    $('#modal_distrito').val(data.distrito);
                                    hayDatosSunat = true;
                                }
                                if (data.provincia) {
                                    $('#modal_provincia').val(data.provincia);
                                    hayDatosSunat = true;
                                }
                                if (data.departamento) {
                                    $('#modal_departamento').val(data.departamento);
                                    hayDatosSunat = true;
                                }

                                // Mostrar campos SUNAT si hay datos
                                if (hayDatosSunat) {
                                    $('#modal_campos_sunat').slideDown(300);
                                } else {
                                    $('#modal_campos_sunat').hide();
                                }
                            } else if (tipoDoc === 'dni') {
                                if (data.nombre) {
                                    $('#modal_nombre_persona').val(data.nombre.trim());
                                } else if (data.nombres && data.apellido_paterno) {
                                    const nombreCompleto = [
                                        data.nombres,
                                        data.apellido_paterno,
                                        data.apellido_materno || ''
                                    ].filter(Boolean).join(' ');
                                    $('#modal_nombre_persona').val(nombreCompleto);
                                }
                            }
                            mostrarAlertaModal(@json(__('clientes.data_queried_successfully')), 'success');
                        } else {
                            mostrarAlertaModal(
                                @json(__('clientes.no_data_found_for_document')),
                                'warning');
                        }
                    },
                    error: function(xhr) {
                        const mensaje = xhr.responseJSON?.message ||
                            @json(__('clientes.error_querying_document'));
                        mostrarAlertaModal(mensaje, 'danger');
                    },
                    complete: function() {
                        consultandoModal = false;
                        $btn.prop('disabled', false);
                        $icon.removeClass('fa-spinner fa-spin').addClass('fa-search');
                    }
                });
            }

            function mostrarAlertaModal(mensaje, tipo) {
                const alertClass = tipo === 'success' ? 'alert-success' :
                    tipo === 'warning' ? 'alert-warning' : 'alert-danger';
                const $alert = $('#alertClienteModal');
                $alert.removeClass('alert-success alert-warning alert-danger')
                    .addClass(alertClass)
                    .html('<strong>' + mensaje + '</strong>')
                    .fadeIn();

                setTimeout(function() {
                    $alert.fadeOut();
                }, 5000);
            }

            $('#btn_consultar_modal').on('click', consultarDocumentoModal);

            // Consultar automáticamente cuando se completa el número de documento
            let timeoutConsultaModal;
            $('#modal_numero_documento').on('input', function() {
                clearTimeout(timeoutConsultaModal);
                const numeroDoc = $(this).val().trim();
                const tipoDoc = $('#modal_tipo_documento').val();

                timeoutConsultaModal = setTimeout(function() {
                    if (tipoDoc === 'ruc' && numeroDoc.length === 11) {
                        consultarDocumentoModal();
                    } else if (tipoDoc === 'dni' && numeroDoc.length === 8) {
                        consultarDocumentoModal();
                    }
                }, 1000);
            });

            // Submit del formulario del modal
            $('#formAgregarCliente').on('submit', function(e) {
                e.preventDefault();

                const $form = $(this);
                const $btn = $('#btnGuardarCliente');
                const $icon = $btn.find('i');

                // Validar campos requeridos antes de enviar
                const tipoDoc = $('#modal_tipo_documento').val();
                const numeroDoc = $('#modal_numero_documento').val().trim();

                // Validar tipo de documento
                if (!tipoDoc || tipoDoc === '') {
                    mostrarAlertaModal(@json(__('clientes.please_select_document_type')), 'danger');
                    $('#modal_tipo_documento').focus();
                    return;
                }

                // Validar número de documento
                if (!numeroDoc) {
                    mostrarAlertaModal(@json(__('clientes.document_number_required')), 'danger');
                    $('#modal_numero_documento').focus();
                    return;
                }

                // Validar campos según tipo de documento
                let error = '';
                if (tipoDoc === 'ruc') {
                    const razonSocial = $('#modal_razon_social').val().trim();
                    if (!razonSocial) {
                        error = @json(__('clientes.business_name_required_ruc'));
                    }
                } else {
                    const nombre = $('#modal_nombre_persona').val().trim();
                    if (!nombre) {
                        error = @json(__('clientes.full_name_required'));
                    }
                }

                if (error) {
                    mostrarAlertaModal(error, 'danger');
                    return;
                }

                // Validar HTML5 antes de enviar
                if (!$form[0].checkValidity()) {
                    $form[0].reportValidity();
                    return;
                }

                // IMPORTANTE: Si el select está disabled, habilitarlo temporalmente para que se envíe su valor
                const $tipoDocSelect = $('#modal_tipo_documento');
                const tipoDocWasDisabled = $tipoDocSelect.prop('disabled');
                if (tipoDocWasDisabled) {
                    $tipoDocSelect.prop('disabled', false);
                }

                $btn.prop('disabled', true);
                $icon.removeClass('fa-save').addClass('fa-spinner fa-spin');

                // Serializar el formulario (ahora con el select habilitado si estaba disabled)
                let formData = $form.serialize();

                // Si el select estaba disabled y tiene valor, asegurarse de que se incluya
                // (a veces serialize() no lo incluye inmediatamente después de habilitarlo)
                if (tipoDocWasDisabled && tipoDoc) {
                    // Verificar si tipo_documento está en los datos serializados
                    if (!formData.includes('tipo_documento=')) {
                        // Agregar manualmente el tipo_documento
                        formData += (formData ? '&' : '') + 'tipo_documento=' + encodeURIComponent(
                            tipoDoc);
                    }
                }

                // Restaurar el estado disabled si estaba deshabilitado
                if (tipoDocWasDisabled) {
                    $tipoDocSelect.prop('disabled', true);
                }

                // Debug: mostrar en consola qué se está enviando (solo en desarrollo)
                if (typeof console !== 'undefined' && console.log) {
                    console.log('Datos del formulario:', formData);
                }

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        if (response.success && response.cliente) {
                            // Agregar el nuevo cliente al select2
                            const clienteSelect = $('#cliente_id');
                            const newOption = new Option(
                                response.cliente.nombre_completo + ' (' + response
                                .cliente
                                .numero_documento + ')',
                                response.cliente.id,
                                true,
                                true
                            );
                            clienteSelect.append(newOption).trigger('change');

                            // Cerrar el modal
                            $('#modalAgregarCliente').modal('hide');

                            // Limpiar el formulario
                            $form[0].reset();
                            $('#alertClienteModal').hide();
                            toggleModalFields(); // Restaurar visibilidad de campos

                            // Mostrar mensaje de éxito
                            if (window.showToast) {
                                window.showToast(
                                    @json(__('clientes.added_and_selected')),
                                    'success');
                            }
                        } else {
                            mostrarAlertaModal(response.message ||
                                @json(__('clientes.error_creating_client')),
                                'danger');
                            $btn.prop('disabled', false);
                            $icon.removeClass('fa-spinner fa-spin').addClass('fa-save');
                        }
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false);
                        $icon.removeClass('fa-spinner fa-spin').addClass('fa-save');

                        if (xhr.status === 422) {
                            // Si el documento ya está registrado, el backend devuelve el
                            // cliente existente: seleccionarlo en lugar de mostrar error
                            const clienteExistente = xhr.responseJSON?.cliente_existente;
                            if (clienteExistente) {
                                const clienteSelect = $('#cliente_id');
                                const newOption = new Option(
                                    clienteExistente.nombre_completo + ' (' +
                                    clienteExistente.numero_documento + ')',
                                    clienteExistente.id,
                                    true,
                                    true
                                );
                                clienteSelect.append(newOption).trigger('change');

                                $('#modalAgregarCliente').modal('hide');
                                $form[0].reset();
                                $('#alertClienteModal').hide();
                                toggleModalFields();

                                if (window.showToast) {
                                    window.showToast(
                                        @json(__('caja.client_already_exists_selected')),
                                        'success');
                                }
                                return;
                            }

                            const errors = xhr.responseJSON?.errors || {};
                            let mensaje = @json(__('clientes.fix_following_errors')) + '<ul>';
                            $.each(errors, function(key, value) {
                                const errorMsg = Array.isArray(value) ? value[0] :
                                    value;
                                // Traducir nombres de campos
                                const campoNombre = {
                                    'tipo_documento': @json(__('clientes.document_type')),
                                    'numero_documento': @json(__('clientes.document_number')),
                                    'nombre': @json(__('common.name')),
                                    'razon_social': @json(__('clientes.business_name')),
                                    'email': @json(__('clientes.email')),
                                    'telefono': @json(__('clientes.phone'))
                                } [key] || key;
                                mensaje += '<li><strong>' + campoNombre +
                                    ':</strong> ' + errorMsg + '</li>';
                            });
                            mensaje += '</ul>';
                            mostrarAlertaModal(mensaje, 'danger');
                        } else {
                            const mensaje = xhr.responseJSON?.message ||
                                @json(__('clientes.error_saving_client'));
                            mostrarAlertaModal(mensaje, 'danger');
                        }
                    }
                });
            });

            // Limpiar formulario cuando se cierra el modal
            $('#modalAgregarCliente').on('hidden.bs.modal', function() {
                $('#formAgregarCliente')[0].reset();
                $('#alertClienteModal').hide();
                // Limpiar campos SUNAT
                $('#modal_estado, #modal_condicion, #modal_ubigeo, #modal_distrito, #modal_provincia, #modal_departamento')
                    .val('');
                $('#modal_campos_sunat').hide();
                // Restaurar opciones del tipo de documento
                $('#modal_tipo_documento').prop('disabled', false);
                $('#modal_tipo_documento').find('option').show();
                toggleModalFields();
            });

            // Inicializar campos al abrir el modal
            $('#modalAgregarCliente').on('show.bs.modal', function() {
                const tipoDocumento = $('input[name="tipo_documento"]:checked').val();
                const modalTipoDoc = $('#modal_tipo_documento');

                // Configurar el tipo de documento según el tipo de comprobante
                if (tipoDocumento === 'boleta') {
                    // Solo permitir DNI
                    modalTipoDoc.val('dni').prop('disabled', true);
                    modalTipoDoc.find('option').not('[value="dni"]').hide();
                } else if (tipoDocumento === 'factura') {
                    // Solo permitir RUC
                    modalTipoDoc.val('ruc').prop('disabled', true);
                    modalTipoDoc.find('option').not('[value="ruc"]').hide();
                } else {
                    // Permitir todos si no hay tipo de documento seleccionado
                    modalTipoDoc.prop('disabled', false);
                    modalTipoDoc.find('option').show();
                }

                toggleModalFields();
            });



            actualizarValidacionCliente();


            $('#tipoCuenta').on('change', function() {
                const tipoCuenta = $(this).val();
                const contenedorPagosUnicos = $('#contenedorPagosUnicos');
                const contenedorCuentasSeparadas = $('#contenedorCuentasSeparadas');

                if (tipoCuenta === 'unica') {
                    contenedorPagosUnicos.show();
                    contenedorCuentasSeparadas.hide();
                } else {
                    contenedorPagosUnicos.hide();
                    contenedorCuentasSeparadas.show();

                    const contenedorItems = $('#contenedorDivisionItems');
                    contenedorItems.show();
                    if ($('#listaCuentasSeparadasItems .division-item-inline').length === 0) {
                        agregarCuentaItemInline();
                    }
                }
            });



            $('#tipoCuenta').trigger('change');

            @can('aplicar descuentos')

                $(document).on('click', '.btn-editar-descuento', function() {
                    const detalleId = $(this).data('detalle-id');
                    const btn = $(this);

                    if (btn.hasClass('disabled') || btn.prop('disabled')) {
                        return;
                    }

                    const displayDiv = $(`.descuento-display-${detalleId}`);
                    const editDiv = $(`.descuento-edit-${detalleId}`);


                    $('.descuento-edit').each(function() {
                        const classes = $(this).attr('class');
                        const match = classes.match(/descuento-edit-(\d+)/);
                        if (match) {
                            const otherDetalleId = match[1];
                            if (otherDetalleId != detalleId) {
                                $(`.descuento-edit-${otherDetalleId}`).hide();
                                $(`.descuento-display-${otherDetalleId}`).show();
                            }
                        }
                    });

                    displayDiv.hide();
                    editDiv.show();
                    editDiv.find('.descuento-input').focus();
                });


                $(document).on('click', '.btn-cancelar-descuento', function() {
                    const detalleId = $(this).data('detalle-id');
                    const displayDiv = $(`.descuento-display-${detalleId}`);
                    const editDiv = $(`.descuento-edit-${detalleId}`);

                    editDiv.hide();
                    displayDiv.show();
                });


                $(document).on('click', '.btn-guardar-descuento', function() {
                    const detalleId = $(this).data('detalle-id');
                    const input = $(`.descuento-edit-${detalleId} .descuento-input`);
                    const descuento = parseFloat(input.val()) || 0;
                    const maxDescuento = parseFloat(input.data('subtotal'));
                    const subtotal = parseFloat(input.data('subtotal'));

                    if (descuento > maxDescuento) {
                        if (window.showToast) {
                            window.showToast(@json(__('caja.discount_cannot_exceed_subtotal')), 'warning');
                        }
                        return;
                    }


                    $(this).prop('disabled', true);
                    $(`.descuento-edit-${detalleId} .btn-cancelar-descuento`).prop('disabled', true);


                    const formData = new FormData();
                    formData.append('_token', '{{ csrf_token() }}');
                    formData.append('descuento', descuento);
                    formData.append('motivo', '');
                    formData.append('desde_caja', '1');
                    const routeTemplateDesc =
                        '{{ route('pedidos.aplicar-descuento-linea', ['detalle' => ':id']) }}';
                    const routeUrlDesc = routeTemplateDesc.replace(':id', detalleId);

                    axios.post(routeUrlDesc, formData, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        })
                        .then(response => {
                            if (response.data && response.data.success) {

                                const displayDiv = $(`.descuento-display-${detalleId}`);
                                const editDiv = $(`.descuento-edit-${detalleId}`);
                                const subtotalDiv = $(`.subtotal-display-${detalleId}`);
                                const nuevoSubtotal = subtotal - descuento;


                                if (descuento != 0) {
                                    if (descuento > 0) {
                                        displayDiv.html(
                                            `<span class="badge badge-danger">-S/.${descuento.toFixed(2)}</span>`
                                        );
                                        subtotalDiv.html(`
                                        <small class="text-muted d-block text-decoration-line-through">
                                            S/.${subtotal.toFixed(2)}
                                        </small>
                                        <span class="text-danger">S/.${nuevoSubtotal.toFixed(2)}</span>
                                    `);
                                    } else {
                                        displayDiv.html(
                                            `<span class="badge badge-success">+S/.${Math.abs(descuento).toFixed(2)}</span>`
                                        );
                                        subtotalDiv.html(`
                                        <small class="text-muted d-block text-decoration-line-through">
                                            S/.${subtotal.toFixed(2)}
                                        </small>
                                        <span class="text-success">S/.${nuevoSubtotal.toFixed(2)}</span>
                                    `);
                                    }
                                } else {
                                    displayDiv.html(
                                        `<span class="text-muted small">S/.0.00</span>`);
                                    subtotalDiv.html(`S/.${subtotal.toFixed(2)}`);
                                }

                                editDiv.hide();
                                displayDiv.show();


                                setTimeout(() => {
                                    location.reload();
                                }, 500);
                            }
                        })
                        .catch(error => {
                            console.error('@lang('caja.error_console')', error);
                            let errorMessage = '@lang('caja.error_saving_discount')';

                            if (error.response) {
                                if (error.response.data && error.response.data.error) {
                                    errorMessage = error.response.data.error;
                                } else if (error.response.data && error.response.data.message) {
                                    errorMessage = error.response.data.message;
                                } else if (error.response.status === 403) {
                                    if (error.response.data && error.response.data.error) {
                                        errorMessage = error.response.data.error;
                                    } else {
                                        errorMessage =
                                            @json(__('caja.no_permission_or_cash_closed'));
                                    }
                                } else if (error.response.status === 422) {
                                    const errors = error.response.data.errors;
                                    if (errors) {
                                        const firstError = Object.values(errors)[0];
                                        errorMessage = Array.isArray(firstError) ? firstError[0] :
                                            firstError;
                                    } else {
                                        errorMessage = @json(__('caja.validation_error')) + ' ' + (error
                                            .response.data
                                            .message || @json(__('pedidos.invalid_data')));
                                    }
                                } else {
                                    errorMessage =
                                        @json(__('caja.error_status')) +
                                        ` ${error.response.status}: ${error.response.statusText}`;
                                }
                            } else if (error.request) {

                                errorMessage = @json(__('caja.no_server_response'));
                            }

                            if (window.showToast) {
                                window.showToast(errorMessage, 'error');
                            }

                            const displayDiv = $(`.descuento-display-${detalleId}`);
                            const editDiv = $(`.descuento-edit-${detalleId}`);
                            editDiv.hide();
                            displayDiv.show();
                        })
                        .finally(() => {
                            $(this).prop('disabled', false);
                            $(`.descuento-edit-${detalleId} .btn-cancelar-descuento`).prop(
                                'disabled',
                                false);
                        });
                });


                $(document).on('keypress', '.descuento-input', function(e) {
                    if (e.which === 13) {
                        e.preventDefault();
                        $(this).closest('.descuento-edit').find('.btn-guardar-descuento').click();
                    }
                });
            @endcan


            let contadorPagos = 0;
            const montoPendiente = parseFloat('{{ $montoPendiente }}');


            function agregarPago() {
                contadorPagos++;


                let montoRestante = montoPendiente;
                $('.monto-pago').each(function() {
                    const monto = parseFloat($(this).val()) || 0;
                    montoRestante -= monto;
                });
                montoRestante = Math.max(0, montoRestante);


                const montoInicial = ($('.pago-item').length === 0) ? montoPendiente : 0;

                const html = `
                    <div class="card card-outline card-info mb-3 pago-item" data-index="${contadorPagos}">
                       <div class="card-body ">
                               <button type="button"
                                        class="btn btn-tool text-danger btn-eliminar-pago position-absolute"
                                        style="top: 15px; right: 5px;"
                                        title="@lang('caja.delete_payment')">
                                    <i class="fas fa-times"></i>
                                </button>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">
                                            Método de Pago <span class="text-danger">*</span>
                                        </label>

                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">
                                                    <i class="fas fa-credit-card text-primary"></i>
                                                </span>
                                            </div>
                                            <select id="pago_metodo_${contadorPagos}"
                                                    name="pagos[${contadorPagos}][metodo_pago]"
                                                    class="form-control"
                                                    required>
                                                <option value="efectivo">@lang('caja.cash')</option>
                                                <option value="tarjeta_credito">@lang('pedidos.credit_card')</option>
                                                <option value="tarjeta_debito">@lang('pedidos.debit_card')</option>
                                                <option value="transferencia">@lang('mesas.transfer')</option>
                                                <option value="yape">@lang('caja.yape')</option>
                                                <option value="plin">@lang('caja.plin')</option>
                                                <option value="bcp">@lang('caja.bcp')</option>
                                                <option value="interbank">@lang('caja.interbank')</option>
                                                <option value="otro">@lang('common.other')</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">@lang('caja.amount_label')</label>

                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light">S/</span>
                                            </div>

                                            <input type="number" step="any" min="0"
                                                id="pago_monto_${contadorPagos}"
                                                name="pagos[${contadorPagos}][monto]"
                                                class="form-control text-right monto-pago"
                                                required
                                                value="${montoInicial > 0 ? montoInicial.toFixed(2) : ''}"
                                                placeholder="${montoRestante.toFixed(2)}">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">@lang('caja.received_label')</label>

                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light">S/</span>
                                            </div>
                                            <input type="number" step="any" min="0"
                                                id="pago_monto_recibido_${contadorPagos}"
                                                name="pagos[${contadorPagos}][monto_recibido]"
                                                class="form-control text-right monto-recibido-pago">
                                        </div>

                                        <small class="cambio-pago text-success font-weight-bold"></small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">@lang('caja.notes_label')</label>
                                        <textarea id="pago_observaciones_${contadorPagos}"
                                                name="pagos[${contadorPagos}][observaciones]"
                                                rows="1"
                                                class="form-control form-control-sm"
                                                placeholder="@lang('common.optional')"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                      `;
                $('#listaPagos').append(html);
                const nuevoPagoItem = $(`#listaPagos .pago-item:last`);
                configurarEventosPago(nuevoPagoItem);
                actualizarTotalesPagos();
                if (montoInicial > 0) {
                    const metodoPago = nuevoPagoItem.find('select[name*="[metodo_pago]"]').val();
                    const montoInput = nuevoPagoItem.find('.monto-pago');
                    if (metodoPago === 'efectivo') {

                        nuevoPagoItem.find('.monto-recibido-pago').val(montoInicial.toFixed(2));

                        setTimeout(() => {
                            calcularCambioPago(montoInput);
                        }, 100);
                    }
                }
            }


            function configurarEventosPago(pagoItem) {

                pagoItem.find('select[name*="[metodo_pago]"]').off('change').on('change', function() {
                    const metodoPago = $(this).val();
                    const billetesRapidos = pagoItem.find('.billetes-rapidos');
                    if (metodoPago === 'efectivo') {
                        billetesRapidos.show();
                    } else {
                        billetesRapidos.hide();
                    }
                    calcularCambioPago(pagoItem.find('.monto-pago'));
                });


                const metodoPagoInicial = pagoItem.find('select[name*="[metodo_pago]"]').val();
                if (metodoPagoInicial === 'efectivo') {
                    pagoItem.find('.billetes-rapidos').show();
                }


                pagoItem.find('.monto-pago').off('input').on('input', function() {
                    actualizarTotalesPagos();
                    calcularCambioPago($(this));
                });


                pagoItem.find('.monto-recibido-pago').off('input').on('input', function() {
                    calcularCambioPago(pagoItem.find('.monto-pago'));
                });


                pagoItem.find('.btn-billete').off('click').on('click', function() {
                    const montoBillete = parseFloat($(this).data('monto'));
                    const inputRecibido = pagoItem.find('.monto-recibido-pago');
                    const montoActual = parseFloat(inputRecibido.val()) || 0;
                    inputRecibido.val((montoActual + montoBillete).toFixed(2)).trigger('input');
                });
            }


            async function calcularCambioPago(montoInput) {
                const pagoItem = montoInput.closest('.pago-item');
                const montoAPagar = parseFloat(montoInput.val()) || 0;
                const montoRecibido = parseFloat(pagoItem.find('.monto-recibido-pago').val()) || 0;
                const cambioElement = pagoItem.find('.cambio-pago');
                const metodoPago = pagoItem.find('select[name*="[metodo_pago]"]').val();

                if (metodoPago === 'efectivo' && montoRecibido > 0 && montoAPagar > 0) {
                    try {
                        const resultado = await ApiUtils.calcularCambio(montoAPagar, montoRecibido);

                        if (resultado && resultado.success) {
                            // Los datos están dentro de resultado.data porque jsonSuccess() los envuelve ahí
                            const data = resultado.data || resultado;

                            const estado = data.estado;
                            const mensaje = data.mensaje;

                            if (estado === 'excedente') {
                                cambioElement.removeClass('text-danger text-warning').addClass(
                                        'text-success')
                                    .html(`<i class="fas fa-arrow-up"></i> ${mensaje}`);
                            } else if (estado === 'faltante') {
                                cambioElement.removeClass('text-success text-warning').addClass(
                                        'text-danger')
                                    .html(`<i class="fas fa-arrow-down"></i> ${mensaje}`);
                            } else {
                                cambioElement.removeClass('text-danger text-success').addClass(
                                        'text-warning')
                                    .html(`<i class="fas fa-check"></i> ${mensaje}`);
                            }
                        }
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_change_console')', error);
                        cambioElement.html(
                            '<span class="text-danger">{{ __('pedidos.error_calculating') }}</span>');
                        if (window.showToast) {
                            window.showToast('@lang('caja.error_calculating_change')',
                                'error');
                        }
                    }
                } else {
                    cambioElement.html('');
                }
            }


            $(document).on('click', '.btn-eliminar-pago', function() {
                $(this).closest('.pago-item').remove();
                actualizarTotalesPagos();
            });


            $('#btnAgregarPago').on('click', function() {
                agregarPago();
            });


            async function actualizarTotalesPagos() {

                const pagos = [];
                $('.pago-item').each(function() {
                    const monto = parseFloat($(this).find('.monto-pago').val()) || 0;
                    if (monto > 0) {
                        pagos.push({
                            monto: monto
                        });
                    }
                });


                if (pagos.length === 0) {
                    $('#totalNuevosPagos').text('S/.0.00');
                    const montoPagado = parseFloat('{{ $montoPagado }}');
                    $('#totalPagado').text('S/.' + montoPagado.toFixed(2));
                    const totalPedido = parseFloat('{{ $pedido->total }}');
                    const pendiente = Math.max(0, totalPedido - montoPagado);
                    $('#totalPendiente').text('S/.' + pendiente.toFixed(2));
                    return;
                }


                try {
                    const resultado = await ApiUtils.calcularTotalesPagos(pagos);

                    if (resultado && resultado.success) {
                        // Los datos están dentro de resultado.data porque jsonSuccess() los envuelve ahí
                        const data = resultado.data || resultado;

                        const totalNuevosPagos = parseFloat(data.total_nuevos_pagos || 0);
                        const totalPagado = parseFloat(data.total_pagado || 0);
                        const pendiente = parseFloat(data.pendiente || 0);

                        $('#totalNuevosPagos').text('S/.' + totalNuevosPagos.toFixed(2));
                        $('#totalPagado').text('S/.' + totalPagado.toFixed(2));
                        $('#totalPendiente').text('S/.' + pendiente.toFixed(2));


                        const montoPendiente = parseFloat('{{ $montoPendiente }}');
                        $('.monto-pago').each(function() {
                            const montoActual = parseFloat($(this).val()) || 0;
                            const otrosPagos = totalNuevosPagos - montoActual;
                            const maxDisponible = Math.max(0, montoPendiente - otrosPagos);
                            $(this).attr('data-max', maxDisponible);
                        });
                    }
                } catch (error) {
                    console.error('@lang('caja.error_calculating_totals')', error);
                    if (window.showToast) {
                        window.showToast('@lang('caja.error_calculating_totals')',
                            'error');
                    }
                }
            }


            if ($('.pago-item').length === 0) {
                agregarPago();
            }


            $('#formPago').on('submit', async function(e) {
                e.preventDefault();

                const tipoDocumento = $('input[name="tipo_documento"]:checked').val();
                const clienteId = $('#cliente_id').val();

                // Validar que el cliente tenga el tipo de documento correcto
                if (clienteId) {
                    const clienteOption = $('#cliente_id option:selected');
                    const clienteText = clienteOption.text();
                    const numDocMatch = clienteText.match(/\(([^)]+)\)/);
                    if (numDocMatch) {
                        const numDoc = numDocMatch[1].replace(/\D/g, '');
                        if (tipoDocumento === 'boleta' && numDoc.length !== 8) {
                            if (window.showToast) {
                                window.showToast(
                                    @json(__('caja.receipt_only_dni')),
                                    'error');
                            }
                            actualizandoValidacion = true;
                            $('#cliente_id').val(null);
                            actualizandoValidacion = false;
                            $('#cliente_id').focus();
                            return false;
                        } else if (tipoDocumento === 'factura' && numDoc.length !== 11) {
                            if (window.showToast) {
                                window.showToast(
                                    @json(__('caja.invoice_only_ruc')),
                                    'error');
                            }
                            actualizandoValidacion = true;
                            $('#cliente_id').val(null);
                            actualizandoValidacion = false;
                            $('#cliente_id').focus();
                            return false;
                        }
                    }
                }

                if (tipoDocumento === 'factura' && !clienteId) {
                    if (window.showToast) {
                        window.showToast(@json(__('caja.invoice_requires_client')),
                            'warning');
                    }
                    $('#cliente_id').focus();
                    return false;
                }


                const pagos = [];
                $('.pago-item').each(function() {
                    const monto = parseFloat($(this).find('.monto-pago').val()) || 0;
                    if (monto > 0) {
                        pagos.push({
                            monto: monto
                        });
                    }
                });


                if (pagos.length === 0) {
                    if (window.showToast) {
                        window.showToast(@json(__('caja.must_add_payment_greater_zero')),
                            'warning');
                    }
                    return false;
                }


                try {
                    const resultadoTotales = await ApiUtils.calcularTotalesPagos(pagos);

                    if (resultadoTotales && resultadoTotales.success) {
                        // Los datos están dentro de resultadoTotales.data porque jsonSuccess() los envuelve ahí
                        const data = resultadoTotales.data || resultadoTotales;

                        if (!data.valido) {
                            if (data.excede) {
                                if (window.showToast) {
                                    window.showToast(
                                        @json(__('caja.payments_exceed_order_total')),
                                        'error');
                                }
                            } else {
                                if (window.showToast) {
                                    window.showToast(
                                        @json(__('caja.must_add_payment_greater_zero')),
                                        'warning');
                                }
                            }
                            return false;
                        }
                    } else {
                        if (window.showToast) {
                            window.showToast(
                                '@lang('caja.error_validating_totals')',
                                'error');
                        }
                        return false;
                    }
                } catch (error) {
                    console.error('@lang('caja.error_validating_payments')', error);
                    if (window.showToast) {
                        window.showToast('@lang('caja.error_validating_payments')',
                            'error');
                    }
                    return false;
                }


                let totalNuevosPagosConfirmacion = parseFloat($('#totalNuevosPagos').text().replace(
                    'S/.', '')) || 0;

                let confirmar = false;
                if (window.customConfirm) {
                    confirmar = await window.customConfirm(
                        `@lang('caja.confirm_payments') ${$('.pago-item').length} @lang('caja.payment_s') @lang('caja.for_total') S/.${totalNuevosPagosConfirmacion.toFixed(2)}?`
                    );
                } else {
                    confirmar = confirm(
                        `@lang('caja.confirm_payments') ${$('.pago-item').length} @lang('caja.payment_s') @lang('caja.for_total') S/.${totalNuevosPagosConfirmacion.toFixed(2)}?`
                    );
                }

                if (!confirmar) {
                    return false;
                }


                const formData = new FormData(this);


                const btnPagar = $('#btnPagar');
                const btnOriginalHtml = btnPagar.html();
                btnPagar.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin mr-2"></i>' + '@lang('caja.processing')' + '');


                const timeoutId = setTimeout(() => {
                    btnPagar.prop('disabled', false).html(btnOriginalHtml);
                    if (window.showToast) {
                        window.showToast(
                            '@lang('caja.request_taking_too_long')',
                            'error');
                    } else {
                        alert(
                            @json(__('caja.request_taking_too_long_please_try_again'))
                        );
                    }
                }, 30000);
                axios.post('{{ route('caja.procesar-pago', $pedido) }}', formData, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'Content-Type': 'multipart/form-data'
                        },
                        timeout: 25000
                    })
                    .then(response => {
                        clearTimeout(timeoutId);
                        if (response.data && response.data.success) {
                            // Los datos están dentro de response.data.data porque jsonSuccess() los envuelve ahí
                            const data = response.data.data || response.data;

                            if (window.showToast) {
                                window.showToast(data.message, 'success');
                            }


                            if (data.pedido_estado === 'pagado') {
                                // Redirigir a la factura/boleta/nota de venta y abrir impresión automáticamente
                                const tipoDocumento = data.tipo_documento || 'boleta';
                                const pedidoId = data.pedido_id;

                                let url;
                                if (tipoDocumento === 'factura') {
                                    url = '{{ route('facturas.factura', ':id') }}'.replace(
                                        ':id',
                                        pedidoId);
                                } else if (tipoDocumento === 'nota_venta') {
                                    url = '{{ route('facturas.nota-venta', ':id') }}'.replace(
                                        ':id',
                                        pedidoId);
                                } else {
                                    url = '{{ route('facturas.boleta', ':id') }}'.replace(
                                        ':id',
                                        pedidoId);
                                }

                                // Abrir en nueva ventana y activar impresión automáticamente
                                const nuevaVentana = window.open(url, '_blank');

                                // Esperar a que la ventana cargue y luego imprimir
                                if (nuevaVentana) {
                                    nuevaVentana.onload = function() {
                                        setTimeout(() => {
                                            nuevaVentana.print();
                                        }, 500);
                                    };
                                }

                                // También redirigir la ventana actual después de un tiempo
                                setTimeout(() => {
                                    window.location.href = '{{ route('caja.index') }}';
                                }, 2000);
                            }
                        } else {
                            throw new Error(@json(__('caja.unexpected_server_response')));
                        }
                    })
                    .catch(error => {
                        clearTimeout(timeoutId);
                        console.error('Error:', error);
                        let errorMessage = '@lang('caja.error_processing_payment')';

                        if (error.response) {
                            if (error.response.data && error.response.data.error) {
                                errorMessage = error.response.data.error;
                            } else if (error.response.data && error.response.data.message) {
                                errorMessage = error.response.data.message;
                            } else if (error.response.status === 422) {
                                const errors = error.response.data.errors;
                                if (errors) {
                                    const firstError = Object.values(errors)[0];
                                    errorMessage = Array.isArray(firstError) ? firstError[0] :
                                        firstError;
                                } else {
                                    errorMessage =
                                        '@lang('caja.validation_error_check_data')';
                                }
                            } else if (error.response.status === 500) {
                                errorMessage =
                                    '@lang('caja.internal_server_error')';
                            }
                        } else if (error.request) {
                            errorMessage =
                                '@lang('caja.no_server_response')';
                        } else if (error.code === 'ECONNABORTED' || error.message.includes(
                                'timeout')) {
                            errorMessage =
                                '@lang('caja.request_timed_out')';
                        } else {
                            errorMessage = error.message ||
                                @json(__('caja.unknown_error_processing_request'));
                        }

                        if (window.showToast) {
                            window.showToast(errorMessage, 'error');
                        } else {
                            alert(errorMessage);
                        }
                    })
                    .finally(() => {
                        clearTimeout(timeoutId);
                        btnPagar.prop('disabled', false).html(btnOriginalHtml);
                    });

                return false;
            });

            @can('dividir cuenta')
                const pedidoDetalles = @json($pedidoDetallesData ?? []);


                let contadorDivisionItemsInline = 0;


                function agregarCuentaItemInline() {
                    contadorDivisionItemsInline++;
                    const productosSeleccionados = obtenerProductosSeleccionadosInline();

                    const html = `
                        <div class="card mb-2 division-item-inline border-primary" data-index="${contadorDivisionItemsInline}">
                            <div class="card-header bg-primary text-white py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-user mr-1"></i>
                                        Cuenta #${contadorDivisionItemsInline}
                                    </h6>
                                    <button type="button" class="btn btn-xs btn-light btn-eliminar-cuenta-item-inline">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-2">
                                
                                <div class="form-group mb-2">
                                    <label class="small font-weight-bold mb-1">
                                        <i class="fas fa-shopping-cart mr-1"></i>@lang('caja.products_label')
                                    </label>
                                    <div class="border rounded p-2" style="max-height: 150px; overflow-y: auto; background-color: #f8f9fa;">
                                        ${pedidoDetalles.filter(d => !productosSeleccionados.includes(parseInt(d.id))).map(d => {
                                            const cantidad = parseFloat(d.cantidad) || 0;
                                            const precioUnitario = parseFloat(d.precio_unitario) || 0;
                                            const subtotal = parseFloat(d.subtotal) || 0;
                                            const descuento = parseFloat(d.descuento) || 0;
                                            
                                            return `
                                                                                                                                                                                                                                                                                                                                                                                                                                             <div class="form-check py-1 border-bottom">
                                                                                                                                                                                                                                                                                                                                                                                                                                                    <input class="form-check-input item-checkbox-inline-${contadorDivisionItemsInline}" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                        type="checkbox" value="${d.id}" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                       id="item_inline_${contadorDivisionItemsInline}_${d.id}">
                                                                                                                                                                                                                                                                                                                                                                                                                                       <label class="form-check-label w-100 mb-0" for="item_inline_${contadorDivisionItemsInline}_${d.id}" style="cursor: pointer;">
                                                                                                                                                                                                                                                                                                                                                                                                                                                       <div class="d-flex justify-content-between align-items-center">
                                                                                                                                                                                                                                                                                                                                                                                                                                                          <div class="flex-grow-1">
                                                                                                                                                                                                                                                                                                                                                                                                                                         <strong class="small">${d.nombre}</strong>
                                                                                                                                                                                                                                                                                                                                                                                                                                                          <small class="text-muted d-block">${cantidad} × S/.${precioUnitario.toFixed(2)}</small>
                                                                                                                                                                                                                                                                                                                                                                                                                                           </div>
                                                                                                                                                                                                                                                                                                                                                                                                                  <div class="text-right ml-2">
                                                                                                                                                                                                                                                                                                                                                                                                                                        <span class="badge badge-sm badge-info">S/.${subtotal.toFixed(2)}</span>
                                                                                                                                                                                                                                                                                                                                                                                                                                ${descuento != 0 ? (descuento > 0 ? `<small class="text-danger d-block">-S/.${descuento.toFixed(2)}</small>` : `<small class="text-success d-block">+S/.${Math.abs(descuento).toFixed(2)}</small>`) : ''}
                                                                                                                                                                                                                                                                                                                                                                                                                        </div>                                                                                                        </div>
                                                                                                                                                                                                                                                                                                                                                                                                                        </label>                                                                                                               </div>
                                                                                                                                                                                                                                                                                                                                                                                                                         `;
                                        }).join('')}
                                    </div>
                                </div>
                                
                                
                                <div class="row mb-2">
                                    <div class="col-md-6">
                                        <label class="small font-weight-bold mb-1">
                                            <i class="fas fa-file-invoice mr-1"></i>@lang('caja.document_label_inline')
                                        </label>
                                        <div class="btn-group btn-group-sm btn-group-toggle" data-toggle="buttons">
                                            <label class="btn btn-outline-primary active">
                                                <input type="radio" name="tipo_documento_cuenta_${contadorDivisionItemsInline}" 
                                                    class="tipo-documento-cuenta-${contadorDivisionItemsInline}" 
                                                    value="boleta" checked> @lang('caja.receipt')
                                            </label>
                                            <label class="btn btn-outline-primary">
                                                <input type="radio" name="tipo_documento_cuenta_${contadorDivisionItemsInline}" 
                                                    class="tipo-documento-cuenta-${contadorDivisionItemsInline}" 
                                                    value="factura"> @lang('caja.invoice')
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 cliente-factura-cuenta-${contadorDivisionItemsInline}" style="display: none;">
                                        <label class="small font-weight-bold mb-1" for="cliente_cuenta_${contadorDivisionItemsInline}">@lang('caja.client_label_colon_inline')</label>
                                        <select id="cliente_cuenta_${contadorDivisionItemsInline}" 
                                            class="form-control form-control-sm select2 cliente-cuenta-${contadorDivisionItemsInline}" 
                                            style="width: 100%;">
                                            <option value="">@lang('pedidos.select_client')</option>
                                            @foreach (\App\Models\Cliente::all() as $cliente)
                                                <option value="{{ $cliente->id }}">{{ $cliente->nombre_completo }} - {{ $cliente->nit ?? __('caja.without_nit') }}</option>
                                            @endforeach
                                        </select>
                                        <small class="form-text text-danger cliente-requerido-cuenta-${contadorDivisionItemsInline}" style="display: none;">
                                            * Requerido
                                        </small>
                                    </div>
                                </div>

                                
                                <div class="row mb-2">
                                    <div class="col-4 text-center border-right">
                                        <small class="text-muted d-block">@lang('caja.amount_label_small')</small>
                                        <strong class="text-primary monto-cuenta-${contadorDivisionItemsInline}">S/.0.00</strong>
                                    </div>
                                    <div class="col-4 text-center border-right">
                                        <small class="text-muted d-block">@lang('caja.paid_label')</small>
                                        <strong class="text-success total-pagado-cuenta-${contadorDivisionItemsInline}">S/.0.00</strong>
                                    </div>
                                    <div class="col-4 text-center">
                                        <small class="text-muted d-block">@lang('caja.pending_label')</small>
                                        <strong class="pendiente-cuenta-${contadorDivisionItemsInline}">S/.0.00</strong>
                                    </div>
                                </div>

                                
                                <div class="form-group mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="small font-weight-bold mb-0">
                                            <i class="fas fa-money-bill-wave mr-1"></i>@lang('caja.payments_label')
                                        </label>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-agregar-pago-cuenta" 
                                            data-cuenta-index="${contadorDivisionItemsInline}">
                                            <i class="fas fa-plus"></i> @lang('caja.add_label')
                                        </button>
                                    </div>
                                    <div class="pagos-cuenta-${contadorDivisionItemsInline}">
                                        
                                    </div>
                                </div>

                                
                                <button type="button" class="btn btn-success btn-sm btn-block btn-procesar-cuenta" 
                                    data-cuenta-index="${contadorDivisionItemsInline}">
                                    <i class="fas fa-check mr-1"></i>
                                    Procesar Pago
                                </button>
                            </div>
                        </div>
                    `;
                    $('#listaCuentasSeparadasItems').append(html);


                    $(`.cliente-cuenta-${contadorDivisionItemsInline}`).select2({
                        theme: 'bootstrap4'
                    }).on('select2:open', function() {

                        const select2 = $(this).data('select2');
                        if (select2 && select2.$container) {
                            select2.$container.removeAttr('aria-hidden');
                            if (select2.$dropdown) {
                                select2.$dropdown.removeAttr('aria-hidden');
                            }
                        }
                    }).on('select2:close', function() {
                        const select2 = $(this).data('select2');
                        if (select2 && select2.$container) {
                            setTimeout(function() {
                                const container = select2.$container;
                                if (!container.find('.select2-selection').is(':focus') &&
                                    !container.find('.select2-search__field').is(':focus') &&
                                    (!document.activeElement || !container[0].contains(document
                                        .activeElement))) {
                                    container.attr('aria-hidden', 'true');
                                }
                            }, 150);
                        }
                    });


                    $(`.tipo-documento-cuenta-${contadorDivisionItemsInline}`).on('change', function() {
                        const tipoDocumento = $(this).val();
                        const cuentaIndex = contadorDivisionItemsInline;
                        const clienteDiv = $(`.cliente-factura-cuenta-${cuentaIndex}`);
                        const clienteSelect = $(`.cliente-cuenta-${cuentaIndex}`);
                        const clienteRequerido = $(`.cliente-requerido-cuenta-${cuentaIndex}`);

                        if (tipoDocumento === 'factura') {
                            clienteDiv.show();
                            if (!clienteSelect.val()) {
                                clienteSelect.addClass('border-warning');
                                clienteRequerido.show();
                            } else {
                                clienteSelect.removeClass('border-warning');
                                clienteRequerido.hide();
                            }
                        } else {
                            clienteDiv.hide();
                            clienteSelect.removeClass('border-warning');
                            clienteRequerido.hide();
                        }
                    });


                    $(`.tipo-documento-cuenta-${contadorDivisionItemsInline}`).closest('.btn-group-toggle').on(
                        'change', 'input[type="radio"]',
                        function() {
                            const tipoDocumento = $(this).val();
                            const cuentaIndex = contadorDivisionItemsInline;
                            const clienteDiv = $(`.cliente-factura-cuenta-${cuentaIndex}`);
                            const clienteSelect = $(`.cliente-cuenta-${cuentaIndex}`);
                            const clienteRequerido = $(`.cliente-requerido-cuenta-${cuentaIndex}`);

                            if (tipoDocumento === 'factura') {
                                clienteDiv.show();
                                if (!clienteSelect.val()) {
                                    clienteSelect.addClass('border-warning');
                                    clienteRequerido.show();
                                } else {
                                    clienteSelect.removeClass('border-warning');
                                    clienteRequerido.hide();
                                }
                            } else {
                                clienteDiv.hide();
                                clienteSelect.removeClass('border-warning');
                                clienteRequerido.hide();
                            }
                        });


                    $(`.cliente-cuenta-${contadorDivisionItemsInline}`).on('change', function() {
                        if ($(this).val()) {
                            $(this).removeClass('border-warning');
                            $(`.cliente-requerido-cuenta-${contadorDivisionItemsInline}`).hide();
                        }
                    });


                    const divisionCard = $(
                        `.division-item-inline[data-index="${contadorDivisionItemsInline}"]`);
                    calcularMontoDivisionItemInline(divisionCard);

                    actualizarDisponibilidadProductosInline();
                }


                function obtenerProductosSeleccionadosInline() {
                    const productosSeleccionados = [];
                    $('.division-item-inline').each(function() {
                        $(this).find('input[type="checkbox"]:checked').each(function() {
                            const productoId = parseInt($(this).val());
                            if (!isNaN(productoId) && productoId > 0 && !productosSeleccionados
                                .includes(productoId)) {
                                productosSeleccionados.push(productoId);
                            }
                        });
                    });
                    return productosSeleccionados;
                }


                function actualizarDisponibilidadProductosInline() {
                    const productosSeleccionados = obtenerProductosSeleccionadosInline();

                    $('.division-item-inline').each(function() {
                        const divisionCard = $(this);
                        const index = divisionCard.data('index');
                        divisionCard.find('input[type="checkbox"]').each(function() {
                            const checkbox = $(this);
                            const productoId = parseInt(checkbox.val());
                            const estaMarcado = checkbox.is(':checked');
                            const estaEnOtraDivision = productosSeleccionados.includes(
                                productoId) && !estaMarcado;
                            const formCheck = checkbox.closest('.form-check');

                            if (estaEnOtraDivision) {
                                formCheck.hide();
                            } else {
                                formCheck.show();
                                checkbox.prop('disabled', false);
                            }
                        });
                    });
                }


                async function calcularMontoDivisionItemInline(divisionCard) {
                    const index = divisionCard.data('index');
                    const selectedItems = divisionCard.find(`.item-checkbox-inline-${index}:checked`);


                    if (selectedItems.length === 0) {
                        const cuentaIndex = divisionCard.data('index');
                        $(`.monto-cuenta-${cuentaIndex}`).text('S/.0.00');
                        actualizarResumenCuenta(cuentaIndex);
                        actualizarTotalItemsInline();
                        return;
                    }


                    const detalleIds = [];
                    selectedItems.each(function() {
                        detalleIds.push(parseInt($(this).val()));
                    });


                    try {
                        const resultado = await ApiUtils.calcularDivisionItems(detalleIds);

                        if (resultado.success) {
                            // Los datos están dentro de resultado.data porque jsonSuccess() los envuelve ahí
                            const data = resultado.data || resultado;
                            const monto = data.monto;


                            const cuentaIndex = divisionCard.data('index');
                            $(`.monto-cuenta-${cuentaIndex}`).text('S/.' + monto.toFixed(2));
                            actualizarResumenCuenta(cuentaIndex);


                            actualizarTotalItemsInline();
                        } else {
                            console.error('@lang('caja.error_calculating_amount')', resultado.error);
                            if (window.showToast) {
                                window.showToast(resultado.error || '@lang('caja.error_calculating_division_amount')',
                                    'error');
                            }
                        }
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_proportional_amount')', error);
                        let errorMessage = '@lang('caja.error_calculating_amount')';

                        if (error.response && error.response.data && error.response.data.error) {
                            errorMessage = error.response.data.error;
                        }

                        if (window.showToast) {
                            window.showToast(errorMessage, 'error');
                        }


                        const cuentaIndex = divisionCard.data('index');
                        $(`.monto-cuenta-${cuentaIndex}`).text('S/.0.00');
                        actualizarResumenCuenta(cuentaIndex);
                        actualizarTotalItemsInline();
                    }
                }


                function actualizarResumenCuenta(cuentaIndex) {
                    let totalPagado = 0;
                    $(`.pago-item-cuenta-${cuentaIndex} .monto-pago-cuenta`).each(function() {
                        const valor = parseFloat($(this).val()) || 0;
                        totalPagado += valor;
                    });

                    const montoCuenta = parseFloat($(`.monto-cuenta-${cuentaIndex}`).text().replace('S/.', '')
                        .replace(',', '')) || 0;
                    const pendiente = Math.max(0, montoCuenta - totalPagado);

                    $(`.total-pagado-cuenta-${cuentaIndex}`).text('S/.' + totalPagado.toFixed(2));
                    const pendienteElement = $(`.pendiente-cuenta-${cuentaIndex}`);
                    pendienteElement.text('S/.' + pendiente.toFixed(2));

                    if (pendiente > 0.01) {
                        pendienteElement.removeClass('text-success').addClass('text-danger');
                    } else {
                        pendienteElement.removeClass('text-danger').addClass('text-success');
                    }
                }


                async function calcularCambioPagoCuenta(montoInput, cuentaIndex) {
                    const pagoItem = montoInput.closest(`.pago-item-cuenta-${cuentaIndex}`);
                    const montoAPagar = parseFloat(montoInput.val()) || 0;
                    const montoRecibido = parseFloat(pagoItem.find('.monto-recibido-pago-cuenta').val()) ||
                        0;
                    const cambioElement = pagoItem.find('.cambio-pago-cuenta');
                    const metodoPago = pagoItem.find('.metodo-pago-cuenta').val();

                    if (metodoPago === 'efectivo' && montoRecibido > 0 && montoAPagar > 0) {
                        try {
                            const resultado = await ApiUtils.calcularCambio(montoAPagar, montoRecibido);

                            if (resultado && resultado.success) {
                                // Los datos están dentro de resultado.data porque jsonSuccess() los envuelve ahí
                                const data = resultado.data || resultado;

                                const estado = data.estado;
                                const mensaje = data.mensaje;

                                if (estado === 'excedente') {
                                    cambioElement.removeClass('text-danger text-warning').addClass(
                                            'text-success')
                                        .html(`<i class="fas fa-arrow-up"></i> ${mensaje}`);
                                } else if (estado === 'faltante') {
                                    cambioElement.removeClass('text-success text-warning').addClass(
                                            'text-danger')
                                        .html(`<i class="fas fa-arrow-down"></i> ${mensaje}`);
                                } else {
                                    cambioElement.removeClass('text-danger text-success').addClass(
                                            'text-warning')
                                        .html(`<i class="fas fa-check"></i> ${mensaje}`);
                                }
                            }
                        } catch (error) {
                            console.error('@lang('caja.error_calculating_change_console')', error);
                            cambioElement.html(
                                '<span class="text-danger">{{ __('pedidos.error_calculating') }}</span>'
                            );
                            if (window.showToast) {
                                window.showToast('@lang('caja.error_calculating_change')',
                                    'error');
                            }
                        }
                    } else {
                        cambioElement.html('');
                    }
                }


                function agregarPagoCuenta(cuentaIndex) {
                    const contadorPago = $(`.pago-item-cuenta-${cuentaIndex}`).length + 1;
                    const montoCuenta = parseFloat($(`.monto-cuenta-${cuentaIndex}`).text().replace('S/.', '')
                        .replace(',', '')) || 0;
                    const totalPagado = parseFloat($(`.total-pagado-cuenta-${cuentaIndex}`).text().replace(
                            'S/.',
                            '')
                        .replace(',', '')) || 0;
                    const pendiente = montoCuenta - totalPagado;

                    const html = `
                        <div class="card mb-1 pago-item-cuenta-${cuentaIndex}" data-pago-index="${contadorPago}">
                            <div class="card-body p-2">
                                <div class="row align-items-end">
                                    <div class="col-md-3">
                                        <label class="small mb-1">@lang('caja.payment_method')</label>
                                        <select class="form-control form-control-sm metodo-pago-cuenta" required>
                                            <option value="efectivo">@lang('caja.cash')</option>
                                            <option value="tarjeta_credito">@lang('caja.credit_card_short')</option>
                                            <option value="tarjeta_debito">@lang('caja.debit_card_short')</option>
                                            <option value="transferencia">@lang('mesas.transfer')</option>
                                            <option value="yape">@lang('caja.yape')</option>
                                            <option value="plin">@lang('caja.plin')</option>
                                            <option value="bcp">@lang('caja.bcp')</option>
                                            <option value="interbank">@lang('caja.interbank')</option>
                                            <option value="otro">@lang('common.other')</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">@lang('caja.to_pay')</label>
                                            <input type="number" step="any" min="0"
                                            class="form-control form-control-sm monto-pago-cuenta text-right" 
                                            required placeholder="${pendiente.toFixed(2)}" 
                                            value="${pendiente > 0 ? pendiente.toFixed(2) : ''}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small mb-1">@lang('caja.received')</label>
                                        <input type="number" step="any" min="0" 
                                        <input type="number" step="any" min="0" 
                                            class="form-control form-control-sm monto-recibido-pago-cuenta text-right" 
                                            placeholder="0.00">
                                        <small class="cambio-pago-cuenta text-muted" style="font-size: 0.7rem; display: block; line-height: 1.2; min-height: 14px;"></small>
                                   
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-danger btn-xs btn-block btn-eliminar-pago-cuenta" title="@lang('common.delete')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    $(`.pagos-cuenta-${cuentaIndex}`).append(html);


                    $(`.pago-item-cuenta-${cuentaIndex} .monto-pago-cuenta`).off('input').on('input',
                        function() {
                            actualizarResumenCuenta(cuentaIndex);
                            calcularCambioPagoCuenta($(this), cuentaIndex);
                        });


                    $(`.pago-item-cuenta-${cuentaIndex} .monto-recibido-pago-cuenta`).off('input').on('input',
                        function() {
                            const montoInput = $(this).closest(`.pago-item-cuenta-${cuentaIndex}`).find(
                                '.monto-pago-cuenta');
                            calcularCambioPagoCuenta(montoInput, cuentaIndex);
                        });



                    $(`.pago-item-cuenta-${cuentaIndex} .btn-billete-cuenta`).off('click').on('click',
                        function() {
                            const montoBillete = parseFloat($(this).data('monto'));
                            const pagoItem = $(this).closest('[class*="pago-item-cuenta-"]');
                            const inputRecibido = pagoItem.find('.monto-recibido-pago-cuenta');
                            const montoActual = parseFloat(inputRecibido.val()) || 0;
                            inputRecibido.val((montoActual + montoBillete).toFixed(2)).trigger('input');
                        });


                    const metodoPagoInicial = $(`.pago-item-cuenta-${cuentaIndex} .metodo-pago-cuenta`).last()
                        .val();
                    if (metodoPagoInicial === 'efectivo') {
                        $(`.pago-item-cuenta-${cuentaIndex} .billetes-rapidos-cuenta`).last().show();
                    }

                    $(document).on('change', '.metodo-pago-cuenta', function() {
                        const pagoItem = $(this).closest('[class*="pago-item-cuenta-"]');
                        const claseCompleta = pagoItem.attr('class') || '';
                        const match = claseCompleta.match(/pago-item-cuenta-(\d+)/);
                        const cuentaIndexMatch = match ? match[1] : null;
                        if (cuentaIndexMatch) {
                            const montoInput = pagoItem.find('.monto-pago-cuenta');
                            const metodoPago = $(this).val();
                            const billetesRapidos = pagoItem.find('.billetes-rapidos-cuenta');
                            if (metodoPago === 'efectivo') {
                                billetesRapidos.show();
                            } else {
                                billetesRapidos.hide();
                            }
                            calcularCambioPagoCuenta(montoInput, cuentaIndexMatch);
                        }
                    });




                }


                function actualizarTotalItemsInline() {

                    let total = 0;
                    $('.division-item-inline').each(function() {
                        const cuentaIndex = $(this).data('index');
                        const montoTexto = $(`.monto-cuenta-${cuentaIndex}`).text().replace('S/.', '')
                            .replace(',', '');
                        const valor = parseFloat(montoTexto) || 0;
                        total += valor;
                    });

                    const totalPedido = {{ $pedido->total }};
                    const diferencia = Math.abs(total - totalPedido);

                    $('#totalDivididoItemsInline').text(total.toFixed(2));
                    const mensajeError = $('#mensajeErrorItemsInline');
                    if (diferencia > 0.01) {
                        mensajeError.removeClass('d-none').html(
                            `<br><strong class="text-danger">@lang('caja.difference_label') S/.${(totalPedido - total).toFixed(2)}</strong>`
                        );
                    } else {
                        mensajeError.addClass('d-none');
                    }
                }


                $('#btnAgregarCuentaItem').on('click', function() {
                    agregarCuentaItemInline();
                });


                $(document).on('click', '.btn-agregar-pago-cuenta', function() {
                    const cuentaIndex = $(this).data('cuenta-index');
                    agregarPagoCuenta(cuentaIndex);
                });


                $(document).on('click', '.btn-eliminar-pago-cuenta', function() {
                    const pagoCard = $(this).closest('[class*="pago-item-cuenta-"]');
                    const claseCompleta = pagoCard.attr('class') || '';
                    const match = claseCompleta.match(/pago-item-cuenta-(\d+)/);
                    const cuentaIndex = match ? match[1] : null;

                    if (cuentaIndex) {
                        pagoCard.remove();
                        actualizarResumenCuenta(cuentaIndex);
                    } else {
                        pagoCard.remove();
                    }
                });


                $(document).on('click', '.btn-procesar-cuenta', function() {
                    const cuentaIndex = $(this).data('cuenta-index');
                    procesarPagoCuentaIndividual(cuentaIndex);
                });

                $(document).on('click', '.btn-eliminar-cuenta-item-inline', function() {
                    $(this).closest('.division-item-inline').remove();
                    actualizarTotalItemsInline();
                    actualizarDisponibilidadProductosInline();
                });

                $(document).on('change', '.division-item-inline input[type="checkbox"]', function() {
                    const divisionCard = $(this).closest('.division-item-inline');
                    calcularMontoDivisionItemInline(divisionCard);
                    actualizarDisponibilidadProductosInline();
                });

                async function procesarPagoCuentaIndividual(cuentaIndex) {
                    const divisionCard = $(`.division-item-inline[data-index="${cuentaIndex}"]`);
                    const selectedItems = divisionCard.find(`.item-checkbox-inline-${cuentaIndex}:checked`);
                    const detalleIds = [];

                    selectedItems.each(function() {
                        detalleIds.push(parseInt($(this).val()));
                    });

                    if (detalleIds.length === 0) {
                        if (window.showToast) {
                            window.showToast(@json(__('caja.must_select_at_least_one_product')),
                                'warning');
                        }
                        return;
                    }

                    const tipoDocumento = $(`.tipo-documento-cuenta-${cuentaIndex}:checked`).val();
                    const clienteId = $(`.cliente-cuenta-${cuentaIndex}`).val();

                    if (tipoDocumento === 'factura' && !clienteId) {
                        if (window.showToast) {
                            window.showToast(@json(__('caja.invoice_requires_client')),
                                'warning');
                        }
                        $(`.cliente-cuenta-${cuentaIndex}`).focus();
                        return;
                    }
                    let montoCuenta = 0;
                    try {
                        const resultadoCalculo = await ApiUtils.calcularCuentaSeparada(detalleIds);
                        if (resultadoCalculo.success) {
                            // Los datos están dentro de resultadoCalculo.data porque jsonSuccess() los envuelve ahí
                            montoCuenta = (resultadoCalculo.data || resultadoCalculo).monto;
                            $(`.monto-cuenta-${cuentaIndex}`).text('S/.' + montoCuenta.toFixed(2));
                            actualizarResumenCuenta(cuentaIndex);
                        }
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_account_amount')', error);
                        if (window.showToast) {
                            window.showToast(
                                @json(__('caja.error_calculating_account_amount')),
                                'error');
                        }
                        return;
                    }
                    const pagos = [];
                    $(`.pago-item-cuenta-${cuentaIndex}`).each(function() {
                        const metodoPago = $(this).find('.metodo-pago-cuenta').val();
                        const monto = parseFloat($(this).find('.monto-pago-cuenta').val()) || 0;

                        if (monto > 0) {
                            pagos.push({
                                metodo_pago: metodoPago,
                                monto: monto
                            });
                        }
                    });

                    if (pagos.length === 0) {
                        if (window.showToast) {
                            window.showToast(@json(__('caja.must_add_at_least_one_payment')), 'warning');
                        }
                        return;
                    }


                    const totalPagos = pagos.reduce((sum, pago) => sum + pago.monto, 0);
                    if (totalPagos <= 0) {
                        if (window.showToast) {
                            window.showToast(@json(__('caja.must_add_payment_greater_zero')),
                                'warning');
                        }
                        return;
                    }


                    const formData = new FormData();
                    formData.append('_token', '{{ csrf_token() }}');
                    formData.append('cuenta_index', cuentaIndex);
                    formData.append('tipo_documento', tipoDocumento);
                    if (clienteId) {
                        formData.append('cliente_id', clienteId);
                    }

                    detalleIds.forEach((detalleId, index) => {
                        formData.append(`detalle_ids[${index}]`, detalleId);
                    });

                    pagos.forEach((pago, index) => {
                        formData.append(`pagos[${index}][metodo_pago]`, pago.metodo_pago);
                        formData.append(`pagos[${index}][monto]`, pago.monto);
                    });


                    const btnProcesar = $(`.btn-procesar-cuenta[data-cuenta-index="${cuentaIndex}"]`);
                    const btnOriginalHtml = btnProcesar.html();
                    btnProcesar.prop('disabled', true).html(
                        '<i class="fas fa-spinner fa-spin mr-2"></i>' + '@lang('caja.processing')' + '');


                    const timeoutId = setTimeout(() => {
                        btnProcesar.prop('disabled', false).html(btnOriginalHtml);
                        if (window.showToast) {
                            window.showToast(
                                '@lang('caja.request_taking_too_long')',
                                'error');
                        }
                    }, 30000);


                    axios.post('{{ route('caja.procesar-cuenta-separada', $pedido) }}', formData, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'multipart/form-data'
                            },
                            timeout: 25000
                        })
                        .then(response => {
                            clearTimeout(timeoutId);
                            if (response.data && response.data.success) {
                                // Los datos están dentro de response.data.data porque jsonSuccess() los envuelve ahí
                                const data = response.data.data || response.data;

                                if (window.showToast) {
                                    window.showToast(data.message, 'success');
                                }


                                const detalleIdsPagados = data.detalle_ids_pagados || [];
                                const detallesCompletamentePagados = data
                                    .detalles_completamente_pagados || [];


                                detallesCompletamentePagados.forEach(detalleId => {
                                    $('.division-item-inline').each(function() {
                                        const checkbox = $(this).find(
                                            `input[value="${detalleId}"]`);
                                        if (checkbox.length) {
                                            const formCheck = checkbox.closest(
                                                '.form-check');

                                            checkbox.prop('checked', false);

                                            formCheck.fadeOut(300, function() {
                                                $(this).remove();
                                            });
                                        }
                                    });


                                    const filaResumen = $(
                                        `.item-row[data-detalle-id="${detalleId}"]`);
                                    if (filaResumen.length) {
                                        filaResumen.addClass('table-success');
                                        filaResumen.find('td').css('opacity', '0.6');

                                        if (filaResumen.find('.badge-success').length === 0) {
                                            filaResumen.find('td:first').prepend(
                                                '<span class="badge badge-success mr-2"><i class="fas fa-check"></i> ' +
                                                @json(__('mesas.paid')) + '</span>'
                                            );
                                        }
                                    }
                                });


                                const divisionCard = $(
                                    `.division-item-inline[data-index="${cuentaIndex}"]`);
                                divisionCard.find('.card-header').removeClass('bg-primary').addClass(
                                    'bg-success text-white');
                                divisionCard.find('.btn-procesar-cuenta').hide();
                                divisionCard.find('input[type="checkbox"]').prop('disabled', true);
                                divisionCard.find('.form-check').addClass('opacity-50');


                                divisionCard.find('input[type="checkbox"]:checked').prop('checked',
                                    false);

                                if (divisionCard.find('.card-footer').length === 0) {
                                    divisionCard.append(`
                                        <div class="card-footer bg-success text-white">
                                            <i class="fas fa-check-circle mr-2"></i>
                                            ${data.tipo_documento === 'factura' ? '@lang('caja.invoice_issued')' : '@lang('caja.receipt_issued')'}
                                        </div>
                                    `);
                                }


                                actualizarDisponibilidadProductosInline();


                                $('.division-item-inline').each(function() {
                                    calcularMontoDivisionItemInline($(this));
                                });


                                actualizarTotalItemsInline();


                                const montoPagadoTotal = parseFloat(data.monto_pagado_total) || 0;
                                const montoPendiente = parseFloat(data.monto_pendiente) || 0;
                                $('#totalPagado').text('S/.' + montoPagadoTotal.toFixed(2));
                                $('#totalPendiente').text('S/.' + montoPendiente.toFixed(2));


                                if ($('#seccionPagosRealizados').length && data.pagos) {
                                    const pagos = data.pagos || [];
                                    const tbody = $('#seccionPagosRealizados tbody');
                                    tbody.empty();

                                    pagos.forEach(pago => {
                                        const metodoPago = pago.metodo_pago.replace(/_/g, ' ')
                                            .replace(/\b\w/g, l => l.toUpperCase());
                                        const fecha = new Date(pago.created_at).toLocaleString(
                                            'es-PE', {
                                                day: '2-digit',
                                                month: '2-digit',
                                                year: 'numeric',
                                                hour: '2-digit',
                                                minute: '2-digit'
                                            });

                                        tbody.append(`
                                                <tr>
                                                    <td>
                                                        <span class="badge badge-info">${metodoPago}</span>
                                                    </td>
                                                    <td class="text-right font-weight-bold">S/.${parseFloat(pago.monto).toFixed(2)}</td>
                                                    <td>
                                                        <small class="text-muted">${fecha}</small>
                                                    </td>
                                                </tr>
                                            `);
                                    });


                                    const totalPagado = pagos.reduce((sum, pago) => sum + parseFloat(
                                        pago
                                        .monto), 0);
                                    $('#seccionPagosRealizados tfoot th:eq(1)').html(
                                        `<strong class="text-primary">S/.${totalPagado.toFixed(2)}</strong>`
                                    );


                                    $('#seccionPagosRealizados').closest('.card').find('.badge').text(
                                        pagos
                                        .length);


                                    if (pagos.length > 0 && $('#seccionPagosRealizados').closest(
                                            '.card')
                                        .hasClass('collapsed-card')) {
                                        $('#seccionPagosRealizados').closest('.card').removeClass(
                                            'collapsed-card');
                                        $('#seccionPagosRealizados').show();
                                    }
                                }


                                if (data.pedido_estado === 'pagado') {
                                    setTimeout(() => {
                                        window.location.href = '{{ route('caja.index') }}';
                                    }, 1500);
                                }
                            } else {
                                throw new Error(@json(__('caja.unexpected_server_response')));
                            }
                        })
                        .catch(error => {
                            clearTimeout(timeoutId);
                            console.error('@lang('caja.error_console')', error);
                            let errorMessage = @json(__('caja.error_processing_separate_account'));

                            if (error.response) {
                                if (error.response.data && error.response.data.error) {
                                    errorMessage = error.response.data.error;
                                } else if (error.response.data && error.response.data.message) {
                                    errorMessage = error.response.data.message;
                                } else if (error.response.status === 422) {
                                    const errors = error.response.data.errors;
                                    if (errors) {
                                        const firstError = Object.values(errors)[0];
                                        errorMessage = Array.isArray(firstError) ? firstError[0] :
                                            firstError;
                                    } else {
                                        errorMessage =
                                            '@lang('caja.validation_error_check_data')';
                                    }
                                } else if (error.response.status === 500) {
                                    errorMessage =
                                        '@lang('caja.internal_server_error')';
                                }
                            } else if (error.request) {
                                errorMessage =
                                    '@lang('caja.no_server_response')';
                            } else if (error.code === 'ECONNABORTED' || error.message.includes(
                                    'timeout')) {
                                errorMessage =
                                    '@lang('caja.request_timed_out')';
                            } else {
                                errorMessage = error.message ||
                                    @json(__('caja.unknown_error_processing_request'));
                            }

                            if (window.showToast) {
                                window.showToast(errorMessage, 'error');
                            } else {
                                alert(errorMessage);
                            }
                        })
                        .finally(() => {
                            clearTimeout(timeoutId);
                            btnProcesar.prop('disabled', false).html(btnOriginalHtml);
                        });
                }


                let contadorDivisionItems = 0;


                function obtenerProductosSeleccionados(excluirIndex = null) {
                    const productosSeleccionados = [];
                    $('.division-item').each(function() {
                        const index = $(this).data('index');
                        if (excluirIndex !== null && index === excluirIndex) {
                            return;
                        }
                        $(this).find('input[type="checkbox"]:checked').each(function() {
                            const productoId = parseInt($(this).val());
                            if (!isNaN(productoId) && productoId > 0 && !productosSeleccionados
                                .includes(productoId)) {
                                productosSeleccionados.push(productoId);
                            }
                        });
                    });
                    return productosSeleccionados;
                }


                function actualizarDisponibilidadProductos() {
                    const productosSeleccionados = obtenerProductosSeleccionados();

                    $('.division-item').each(function() {
                        const divisionCard = $(this);
                        const index = divisionCard.data('index');
                        divisionCard.find('input[type="checkbox"]').each(function() {
                            const checkbox = $(this);
                            const productoId = parseInt(checkbox.val());
                            const estaMarcado = checkbox.is(':checked');
                            const estaEnOtraDivision = productosSeleccionados.includes(
                                productoId) && !estaMarcado;
                            const formCheck = checkbox.closest('.form-check');


                            if (estaEnOtraDivision) {
                                formCheck.hide();
                            } else {
                                formCheck.show();
                                checkbox.prop('disabled', false);
                                formCheck.removeClass('opacity-50');
                                formCheck.find('label').css('cursor', 'pointer');
                            }
                        });
                    });
                }


                function agregarDivisionItem() {
                    contadorDivisionItems++;
                    const productosSeleccionados = obtenerProductosSeleccionados();

                    const html = `
                        <div class="card mb-3 division-item border-primary" data-index="${contadorDivisionItems}">
                            <div class="card-header bg-primary text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="fas fa-user mr-2"></i>
                                        @lang('caja.separate_account_number')${contadorDivisionItems}
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-light btn-eliminar-division-item">
                                        <i class="fas fa-trash mr-1"></i>@lang('common.delete_label')
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="font-weight-bold">
                                        <i class="fas fa-shopping-cart mr-1"></i>
                                        @lang('caja.select_products_for_account')
                    </label>
                                    <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto; background-color: #f8f9fa;">
                                        ${pedidoDetalles.filter(d => !productosSeleccionados.includes(parseInt(d.id))).map(d => {
                                            const cantidad = parseFloat(d.cantidad) || 0;
                                            const precioUnitario = parseFloat(d.precio_unitario) || 0;
                                            const subtotal = parseFloat(d.subtotal) || 0;
                                            const descuento = parseFloat(d.descuento) || 0;
                                            
                                            return `
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        <div class="form-check mb-2 p-2 border-bottom">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             <input class="form-check-input item-checkbox-${contadorDivisionItems}" type="checkbox" value="${d.id}"id="item_${contadorDivisionItems}_${d.id}">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                <label class="form-check-label w-100" for="item_${contadorDivisionItems}_${d.id}" style="cursor: pointer;">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    <div class="d-flex justify-content-between align-items-center">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         <div> <strong>${d.nombre}</strong>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  <small class="text-muted d-block">@lang('caja.quantity_short') ${cantidad} × S/.${precioUnitario.toFixed(2)}</small>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           </div>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   <div class="text-right">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     <span class="badge badge-info">S/.${subtotal.toFixed(2)}</span>${descuento != 0 ? (descuento > 0 ? `<small class="text-danger d-block">-S/.${descuento.toFixed(2)}</small>` : `<small class="text-success d-block">+S/.${Math.abs(descuento).toFixed(2)}</small>`) : ''}
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      </div>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                </div>
</div>                                                                                                                                                                                                                                                                                                                                                          `;
                                        }).join('')}
                                    </div>
                                    <small class="form-text text-muted mt-2">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        @lang('caja.select_at_least_one_product_help')
                                    </small>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">@lang('caja.payment_method_label'):</label>
                                            <select name="divisiones[${contadorDivisionItems}][metodo_pago]" class="form-control" required>
                                                <option value="efectivo">@lang('caja.cash')</option>
                                                <option value="tarjeta_credito">@lang('pedidos.credit_card')</option>
                                                <option value="tarjeta_debito">@lang('pedidos.debit_card')</option>
                                                <option value="transferencia">@lang('mesas.transfer')</option>
                                                <option value="yape">@lang('caja.yape')</option>
                                                <option value="plin">@lang('caja.plin')</option>
                                                <option value="bcp">@lang('caja.bcp')</option>
                                                <option value="interbank">@lang('caja.interbank')</option>
                                                <option value="otro">@lang('common.other')</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">@lang('caja.amount_to_pay'):</label>
                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text">S/.</span>
                                                </div>
                                                <input type="number" step="any" min="0"                                                    name="divisiones[${contadorDivisionItems}][monto]" 
                                                    class="form-control monto-division-item text-right font-weight-bold" 
                                                    required readonly style="background-color: #e9ecef;">
                                            </div>
                                            <small class="form-text text-muted">
                                                @lang('caja.calculated_automatically')
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>@lang('caja.observations_optional'):</label>
                                            <input type="text" name="divisiones[${contadorDivisionItems}][observaciones]" 
                                                class="form-control" placeholder="@lang('caja.payment_notes')">
                                        </div>
                                    </div>
                                </div>
                    </div>
                    </div>
                    `;
                    $('#divisionesItems').append(html);
                }


                $('#btnAgregarDivisionItem').on('click', function(e) {
                    e.preventDefault();
                    agregarDivisionItem();
                });



                $(document).on('change', '.division-item input[type="checkbox"]', function() {
                    const checkbox = $(this);
                    const divisionCard = checkbox.closest('.division-item');

                    if (divisionCard.length > 0) {

                        calcularMontoDivisionItem(divisionCard);
                        actualizarTotalItems();


                        actualizarDisponibilidadProductos();
                    }
                });

                $(document).on('click', '.btn-eliminar-division-item', function() {
                    $(this).closest('.division-item').remove();
                    actualizarTotalItems();

                    actualizarDisponibilidadProductos();
                });

                async function calcularMontoDivisionItem(divisionCard) {
                    const index = divisionCard.data('index');
                    const selectedItems = divisionCard.find(`.item-checkbox-${index}:checked`);


                    if (selectedItems.length === 0) {
                        divisionCard.find('.monto-division-item').val('0.00');
                        actualizarTotalItems();
                        return;
                    }


                    const detalleIds = [];
                    selectedItems.each(function() {
                        detalleIds.push(parseInt($(this).val()));
                    });


                    try {
                        const resultado = await ApiUtils.calcularDivisionItems(detalleIds);

                        if (resultado.success) {
                            // Los datos están dentro de resultado.data porque jsonSuccess() los envuelve ahí
                            const data = resultado.data || resultado;
                            const monto = data.monto;


                            divisionCard.find('.monto-division-item').val(monto.toFixed(2));


                            actualizarTotalItems();
                        } else {
                            console.error('@lang('caja.error_calculating_amount')', resultado.error);
                            if (window.showToast) {
                                window.showToast(resultado.error || '@lang('caja.error_calculating_division_amount')',
                                    'error');
                            }
                        }
                    } catch (error) {
                        console.error('@lang('caja.error_calculating_proportional_amount')', error);
                        let errorMessage = '@lang('caja.error_calculating_amount')';

                        if (error.response && error.response.data && error.response.data.error) {
                            errorMessage = error.response.data.error;
                        }

                        if (window.showToast) {
                            window.showToast(errorMessage, 'error');
                        }


                        divisionCard.find('.monto-division-item').val('0.00');
                        actualizarTotalItems();
                    }
                }

                function actualizarTotalItems() {

                    let total = 0;
                    $('.monto-division-item').each(function() {
                        const valor = parseFloat($(this).val()) || 0;
                        total += valor;
                    });

                    const totalPedido = {{ $pedido->total }};
                    const diferencia = Math.abs(total - totalPedido);

                    $('#totalDivididoItems').text(total.toFixed(2));


                    const mensajeError = $('#mensajeErrorItems');
                    if (diferencia > 0.01) {
                        mensajeError.removeClass('d-none').html(
                            `<br><strong class="text-danger">@lang('caja.difference_label') S/.${(totalPedido - total).toFixed(2)}</strong>`
                        );
                    } else {
                        mensajeError.addClass('d-none');
                    }
                }

                $('#formDividirItems').on('submit', async function(e) {
                    e.preventDefault();
                    e.stopPropagation();


                    const divisiones = [];
                    $('.division-item').each(function() {
                        const divisionCard = $(this);
                        const index = divisionCard.data('index');
                        const selectedItems = divisionCard.find(
                            `.item-checkbox-${index}:checked`);
                        const detalleIds = [];

                        selectedItems.each(function() {
                            detalleIds.push(parseInt($(this).val()));
                        });

                        if (detalleIds.length > 0) {
                            divisiones.push({
                                detalle_ids: detalleIds,
                                metodo_pago: divisionCard.find(
                                    `select[name="divisiones[${index}][metodo_pago]"]`
                                ).val(),
                                monto: parseFloat(divisionCard.find(
                                    '.monto-division-item').val()) || 0,
                                observaciones: divisionCard.find(
                                    `input[name="divisiones[${index}][observaciones]"]`
                                ).val() || null,
                            });
                        }
                    });


                    try {
                        const validacion = await ApiUtils.validarDivisionItems(divisiones);

                        if (!validacion.valid) {
                            if (window.showToast) {
                                window.showToast(validacion.errors.join('. '), 'error');
                            }
                            return false;
                        }
                    } catch (error) {
                        console.error('@lang('caja.error_validating_division_console')', error);
                        if (window.showToast) {
                            window.showToast(
                                '@lang('caja.error_validating_division')',
                                'error');
                        }
                        return false;
                    }


                    $('.division-item').each(function() {
                        const divisionCard = $(this);
                        const index = divisionCard.data('index');
                        const selectedItems = divisionCard.find(
                            `.item-checkbox-${index}:checked`);


                        divisionCard.find(
                                `input[name="divisiones[${index}][detalle_ids][]"]`)
                            .remove();


                        selectedItems.each(function() {
                            const detalleId = $(this).val();
                            const inputHidden = $(
                                `<input type="hidden" name="divisiones[${index}][detalle_ids][]" value="${detalleId}">`
                            );
                            divisionCard.append(inputHidden);
                        });
                    });


                    $('#formDividirItems').off('submit').get(0).submit();
                });


                $('#modalDividirItems').on('shown.bs.modal', function() {

                    $('#divisionesItems').empty();
                    contadorDivisionItems = 0;

                    if ($('.division-item').length === 0) {
                        agregarDivisionItem();
                    }

                    setTimeout(function() {
                        actualizarDisponibilidadProductos();
                    }, 100);
                });
            @endcan
        });
    }

    // Inicializar cuando jQuery esté disponible
    esperarJQueryYEjecutar();
</script>

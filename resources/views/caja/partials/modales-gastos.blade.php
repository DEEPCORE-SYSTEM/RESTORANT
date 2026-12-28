<div class="modal fade" id="modalGastos" tabindex="-1" role="dialog" aria-labelledby="modalGastosLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalGastosLabel">
                    <i class="fas fa-receipt mr-2"></i>
                    @lang('gastos.expense_management')
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                @can('ver caja')
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-primary" id="btnNuevoGasto">
                                <i class="fas fa-plus mr-1"></i>
                                @lang('gastos.new_expense')
                            </button>
                        </div>
                    </div>
                @endcan
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="tablaGastos">
                        <thead>
                            <tr>
                                <th>@lang('common.id_label')</th>
                                <th>@lang('common.date')</th>
                                <th>@lang('gastos.description')</th>
                                <th>@lang('gastos.category')</th>
                                <th class="text-right">@lang('gastos.amount')</th>
                                <th>@lang('caja.registered_by')</th>
                                <th>@lang('common.actions')</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyGastos">
                            <tr>
                                <td colspan="7" class="text-center">
                                    <i class="fas fa-spinner fa-spin"></i> @lang('common.loading')
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <th colspan="4" class="text-right">@lang('common.total'):</th>
                                <th class="text-right text-danger" id="totalGastosModal">S/.0.00</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('common.close')</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalGastoForm" tabindex="-1" role="dialog" aria-labelledby="modalGastoFormLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalGastoFormLabel">
                    <i class="fas fa-receipt mr-2"></i>
                    <span id="tituloGastoForm">@lang('gastos.new_expense')</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formGasto">
                <div class="modal-body">
                    <input type="hidden" id="gasto_id" name="gasto_id">
                    <div class="form-group">
                        <label for="descripcion_gasto">
                            <i class="fas fa-file-alt mr-1"></i>
                            @lang('gastos.description') <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="descripcion_gasto" name="descripcion" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="monto_gasto">
                                    <i class="fas fa-dollar-sign mr-1"></i>
                                    @lang('gastos.amount') <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">S/.</span>
                                    </div>
                                    <input type="number" step="any" min="0" class="form-control"
                                        id="monto_gasto" name="monto" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fecha_gasto">
                                    <i class="fas fa-calendar mr-1"></i>
                                    @lang('common.date') <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="fecha_gasto" name="fecha" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="categoria_gasto">
                            <i class="fas fa-tags mr-1"></i>
                            @lang('gastos.category')
                        </label>
                        <select class="form-control" id="categoria_gasto" name="categoria">
                            <option value="">@lang('common.select_category')</option>
                            <option value="cocina">@lang('common.kitchen')</option>
                            <option value="limpieza">@lang('common.cleaning')</option>
                            <option value="servicios">@lang('common.services')</option>
                            <option value="mantenimiento">@lang('common.maintenance')</option>
                            <option value="otros">@lang('common.others')</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="observaciones_gasto">
                            <i class="fas fa-comment mr-1"></i>
                            @lang('gastos.observations')
                        </label>
                        <textarea class="form-control" id="observaciones_gasto" name="observaciones" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('common.cancel')</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i>
                        @lang('common.save')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            if (typeof window.gastosInicializado !== 'undefined') return;
            window.gastosInicializado = true;

            const baseUrl = '{{ url('/') }}';
            const csrfToken = '{{ csrf_token() }}';
            const gastosRoutes = {
                listar: '{{ route('gastos.listar') }}',
                store: '{{ route('gastos.store') }}',
                update: (id) => `${baseUrl}/gastos/${id}`,
                destroy: (id) => `${baseUrl}/gastos/${id}`
            };

            function cargarGastos() {
                axios.get(gastosRoutes.listar)
                    .then(response => {
                        if (response.data.success) {
                            renderizarGastos(response.data.gastos, response.data.totalGastos);
                        }
                    })
                    .catch(error => {
                        console.error('@lang('common.error_loading_expenses')', error);
                        $('#tbodyGastos').html(
                            '<tr><td colspan="7" class="text-center text-danger">' + '@lang('common.error_loading_expenses')' +
                            '</td></tr>'
                        );
                    });
            }

            function renderizarGastos(gastos, totalGastos) {
                const tbody = $('#tbodyGastos');
                if (gastos.length === 0) {
                    tbody.html(
                        '<tr><td colspan="7" class="text-center text-muted">' + '@lang('common.no_expenses_registered')' + '</td></tr>');
                    $('#totalGastosModal').text('S/.0.00');
                    $(document).trigger('gastosCargados', [totalGastos]);
                    return;
                }

                const escapeHtml = (value) => $('<div>').text(value ?? '').html();
                const categoriasGastoTrad = {
                    cocina: @json(__('common.kitchen')),
                    limpieza: @json(__('common.cleaning')),
                    servicios: @json(__('common.services')),
                    mantenimiento: @json(__('common.maintenance')),
                    otros: @json(__('common.others'))
                };

                let html = '';
                gastos.forEach(gasto => {
                    const fecha = new Date(gasto.fecha).toLocaleDateString();
                    const rawCat = String(gasto.categoria || '').toLowerCase();
                    const categoriaTexto = rawCat
                        ? (categoriasGastoTrad[rawCat] || gasto.categoria.charAt(0).toUpperCase() + gasto.categoria.slice(1))
                        : '';
                    const categoria = categoriaTexto
                        ? `<span class="badge badge-info">${escapeHtml(categoriaTexto)}</span>`
                        : '<span class="text-muted">-</span>';
                    const idSeguro = parseInt(gasto.id, 10) || 0;
                    html += `
                    <tr>
                        <td>${idSeguro}</td>
                        <td>${escapeHtml(fecha)}</td>
                        <td>${escapeHtml(gasto.descripcion)}</td>
                        <td>${categoria}</td>
                        <td class="text-right"><strong class="text-danger">S/.${parseFloat(gasto.monto).toFixed(2)}</strong></td>
                        <td>${gasto.usuario ? escapeHtml(gasto.usuario.name) : '-'}</td>
                        <td>
                            <button class="btn btn-sm btn-warning btn-editar-gasto" data-gasto-id="${idSeguro}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-eliminar-gasto" data-gasto-id="${idSeguro}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                });
                tbody.html(html);
                $('#totalGastosModal').text(`S/.${parseFloat(totalGastos).toFixed(2)}`);
                $(document).trigger('gastosCargados', [totalGastos]);
            }

            function limpiarFormularioGasto() {
                $('#formGasto')[0].reset();
                $('#gasto_id').val('');
                $('#tituloGastoForm').text('@lang('common.new_expense')');
                $('#fecha_gasto').val(new Date().toISOString().split('T')[0]);
            }


            $('#modalGastos, #modalGastosCerrar').on('show.bs.modal', function() {
                cargarGastos();
            });


            $('#btnNuevoGasto').on('click', function() {
                limpiarFormularioGasto();
                $('#modalGastoForm').modal('show');
            });


            $(document).on('click', '.btn-editar-gasto', function() {
                const gastoId = $(this).data('gasto-id');
                axios.get(`${baseUrl}/gastos/${gastoId}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => {
                        const gasto = response.data;
                        $('#gasto_id').val(gasto.id);
                        $('#descripcion_gasto').val(gasto.descripcion);
                        $('#monto_gasto').val(gasto.monto);
                        const fecha = new Date(gasto.fecha);
                        const fechaFormateada = fecha.toISOString().split('T')[0];
                        $('#fecha_gasto').val(fechaFormateada);
                        $('#categoria_gasto').val(gasto.categoria || '');
                        $('#observaciones_gasto').val(gasto.observaciones || '');
                        $('#tituloGastoForm').text('@lang('common.edit_expense')');
                        $('#modalGastoForm').modal('show');
                    })
                    .catch(error => {
                        console.error('@lang('common.error_loading_expense')', error);
                        alert('@lang('common.error_loading_expense')');
                    });
            });


            $(document).on('click', '.btn-eliminar-gasto', function() {
                const gastoId = $(this).data('gasto-id');
                if (!confirm('@lang('common.are_you_sure_delete_expense')')) return;

                axios.delete(gastosRoutes.destroy(gastoId), {
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => {
                        if (response.data.success) {
                            cargarGastos();
                            alert('@lang('common.expense_deleted_successfully')');

                            if (typeof location !== 'undefined') {
                                setTimeout(() => location.reload(), 500);
                            }
                        }
                    })
                    .catch(error => {
                        console.error('@lang('common.error_deleting_expense_console')', error);
                        alert(error.response?.data?.error || '@lang('common.error_deleting_expense')');
                    });
            });


            $('#formGasto').on('submit', function(e) {
                e.preventDefault();
                const gastoId = $('#gasto_id').val();
                const formData = {
                    descripcion: $('#descripcion_gasto').val(),
                    monto: $('#monto_gasto').val(),
                    fecha: $('#fecha_gasto').val(),
                    categoria: $('#categoria_gasto').val(),
                    observaciones: $('#observaciones_gasto').val()
                };

                const url = gastoId ? gastosRoutes.update(gastoId) : gastosRoutes.store;
                const method = gastoId ? 'PUT' : 'POST';

                axios({
                        method: method,
                        url: url,
                        data: formData,
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => {
                        if (response.data.success) {
                            $('#modalGastoForm').modal('hide');
                            cargarGastos();
                            alert(response.data.message);

                            if (typeof location !== 'undefined') {
                                setTimeout(() => location.reload(), 500);
                            }
                        }
                    })
                    .catch(error => {
                        console.error('@lang('common.error_saving_expense_console')', error);
                        if (error.response?.data?.errors) {
                            let mensaje = '@lang('common.validation_errors')\n';
                            Object.keys(error.response.data.errors).forEach(key => {
                                mensaje += `- ${error.response.data.errors[key][0]}\n`;
                            });
                            alert(mensaje);
                        } else {
                            alert(error.response?.data?.error || '@lang('common.error_saving_expense')');
                        }
                    });
            });


            $('#modalGastoForm').on('hidden.bs.modal', function() {
                limpiarFormularioGasto();
            });
        })();
    </script>
@endpush

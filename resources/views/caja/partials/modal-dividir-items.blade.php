{{-- Modal Dividir Items --}}
@can('dividir cuenta')
    <div class="modal fade" id="modalDividirItems" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h5 class="modal-title text-white">
                        <i class="fas fa-list mr-2"></i>
                        @lang('caja.split_by_items_title')
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                        <span>&times;</span>
                    </button>
                </div>
                <form action="{{ route('caja.dividir-items', $pedido) }}" method="POST" id="formDividirItems" novalidate>
                    @csrf
                    <div class="modal-body">
                        <div id="divisionesItems">
                        </div>
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-primary" id="btnAgregarDivisionItem">
                                <i class="fas fa-plus mr-1"></i>
                                @lang('caja.add_separate_account')
                            </button>
                        </div>
                        <div class="alert alert-warning mt-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>@lang('caja.order_total'):</strong> S/.{{ number_format($pedido->total, 2) }}
                                </div>
                                <div class="col-md-6">
                                    <strong>@lang('caja.total_divided'):</strong> S/.<span id="totalDivididoItems"
                                        class="h5">S/.{{ number_format(0, 2) }}</span>
                                    <span id="mensajeErrorItems" class="text-danger d-none ml-2"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('caja.cancel')</button>
                        <button type="submit" class="btn btn-info btn-lg" id="btnConfirmarDividirItems">
                            <i class="fas fa-check mr-2"></i>
                            @lang('caja.confirm_and_process_separate_payments')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan

<div class="modal fade" id="modalCategoriaForm" tabindex="-1" role="dialog" aria-labelledby="modalCategoriaFormLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalCategoriaFormLabel">
                    <i class="fas fa-tag mr-2"></i>
                    <span id="tituloCategoriaForm">@lang('categorias.new_category')</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formCategoria" method="POST">
                @csrf
                <input type="hidden" id="categoria_id" name="categoria_id" value="{{ old('categoria_id') }}">
                <input type="hidden" id="form_method" name="_method" value="POST">
                <div class="modal-body">
                    @include('categorias.partials.form-fields')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('common.cancel')</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i>
                        <span id="btnSubmitText">@lang('common.save')</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

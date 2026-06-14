<script>
    $(function() {
        var $modalCategoria = $('#modalCategoriaForm');
        var $formCategoria = $('#formCategoria');
        var $tituloForm = $('#tituloCategoriaForm');
        var $btnSubmitText = $('#btnSubmitText');
        var storeUrl = '{{ route('categorias.store') }}';
        var updateUrlTemplate = '{{ route('categorias.update', ['categoria' => ':id']) }}';

        // Traducciones para JavaScript
        var translations = {
            newCategory: @json(__('categorias.new_category')),
            editCategory: @json(__('categorias.edit_category')),
            save: @json(__('common.save')),
            update: @json(__('common.update')),
        };

        // Limpiar formulario al abrir modal para crear
        $('#btnNuevaCategoria').on('click', function() {
            resetFormCategoria();
            $tituloForm.text(translations.newCategory);
            $btnSubmitText.text(translations.save);
            $formCategoria.attr('action', storeUrl);
            $('#form_method').val('POST');
            $('#categoria_id').val('');
        });
        $(document).on('click', '.btn-editar-categoria', function() {
            var categoriaId = $(this).data('categoria-id');
            var categoriaNombre = $(this).data('categoria-nombre');
            var categoriaDescripcion = $(this).data('categoria-descripcion') || '';
            var categoriaOrden = $(this).data('categoria-orden') || 0;
            var categoriaActiva = $(this).data('categoria-activa') == '1';

            resetFormCategoria();

            $('#categoria_id').val(categoriaId);
            $('#nombre_modal').val(categoriaNombre);
            $('#descripcion_modal').val(categoriaDescripcion);
            $('#orden_modal').val(categoriaOrden);
            $('#activa_modal').prop('checked', categoriaActiva);

            $tituloForm.text(translations.editCategory + ': ' + categoriaNombre);
            $btnSubmitText.text(translations.update);
            $formCategoria.attr('action', updateUrlTemplate.replace(':id', categoriaId));
            $('#form_method').val('PUT');

            $modalCategoria.modal('show');
        });

        function resetFormCategoria() {
            $formCategoria[0].reset();
            $('#nombre_modal').removeClass('is-invalid');
            $('#descripcion_modal').removeClass('is-invalid');
            $('#activa_modal').prop('checked', true);
            $('.invalid-feedback').remove();
        }
        $modalCategoria.on('hidden.bs.modal', function() {
            resetFormCategoria();
        });
        @if ($errors->any())
            var categoriaId = $('#categoria_id').val();

            if (categoriaId) {
                $tituloForm.text(translations.editCategory);
                $btnSubmitText.text(translations.update);
                $formCategoria.attr('action', '{{ url('categorias') }}/' + categoriaId);
                $('#form_method').val('PUT');
            } else {
                $tituloForm.text(translations.newCategory);
                $btnSubmitText.text(translations.save);
                $formCategoria.attr('action', storeUrl);
                $('#form_method').val('POST');
            }
            @error('nombre')
                $('#nombre_modal').addClass('is-invalid');
            @enderror
            @error('descripcion')
                $('#descripcion_modal').addClass('is-invalid');
            @enderror

            $modalCategoria.modal('show');
        @endif
    });
</script>

{{-- TAB EMPRESA --}}
<div class="tab-pane fade show active" id="panel-empresa" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="nombre_empresa">@lang('configuracion.nombre_empresa') *</label>
                <input type="text" class="form-control" id="nombre_empresa" name="configuraciones[nombre_empresa]"
                    value="{{ \App\Models\Configuracion::obtener('nombre_empresa', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="ruc">@lang('configuracion.ruc')</label>
                <input type="text" class="form-control" id="ruc" name="configuraciones[ruc]"
                    value="{{ \App\Models\Configuracion::obtener('ruc', '') }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <label for="direccion">@lang('configuracion.direccion')</label>
                <input type="text" class="form-control" id="direccion" name="configuraciones[direccion]"
                    value="{{ \App\Models\Configuracion::obtener('direccion', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="telefono">@lang('configuracion.telefono')</label>
                <input type="text" class="form-control" id="telefono" name="configuraciones[telefono]"
                    value="{{ \App\Models\Configuracion::obtener('telefono', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="email">@lang('configuracion.email')</label>
                <input type="email" class="form-control" id="email" name="configuraciones[email]"
                    value="{{ \App\Models\Configuracion::obtener('email', '') }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <label for="logo">@lang('configuracion.logo_label')</label>
                @php
                    $logoActual = \App\Models\Configuracion::obtener('logo', '');
                    $esArchivo = $logoActual && strpos($logoActual, 'storage/') === 0;
                @endphp
                @if ($logoActual && $esArchivo)
                    <div class="mb-2">
                        <img src="{{ asset($logoActual) }}" alt="@lang('configuracion.current_logo')"
                            class="img-thumbnail logo-preview">
                    </div>
                @elseif($logoActual)
                    <div class="mb-2">
                        <img src="{{ $logoActual }}" alt="@lang('configuracion.current_logo')" style="max-width: 150px; max-height: 150px;"
                            class="img-thumbnail">
                    </div>
                @endif
                <div class="custom-file mb-2">
                    <input type="file" class="custom-file-input" id="logo_archivo" name="logo_archivo"
                        accept="image/*" onchange="previewImage(this, 'previewLogo')">
                    <label class="custom-file-label" for="logo_archivo">
                        {{ $logoActual ? __('common.change_logo') : __('common.upload_logo') }}
                    </label>
                </div>
                <small class="form-text text-muted d-block mb-2">@lang('configuracion.or_enter_url')</small>
                <input type="text" class="form-control" id="logo" name="configuraciones[logo]"
                    value="{{ !$esArchivo ? $logoActual : '' }}" placeholder="@lang('configuracion.logo')">
                <div class="mt-2">
                    <img id="previewLogo" src="#" alt="@lang('unidades.preview')"
                        style="max-width: 150px; max-height: 150px; display: none;" class="img-thumbnail">
                </div>
            </div>
        </div>
    </div>
</div>

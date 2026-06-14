@extends('layouts.app')

@section('title')
    @lang('menu.digital_menu')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">@lang('menu.general_menu')</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-2">
                        @lang('menu.general_menu_description')
                    </p>
                    <div class="input-group input-group-sm mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-link"></i></span>
                        </div>
                        <input type="text" class="form-control" readonly value="{{ $urlMenuGeneral }}">
                        <div class="input-group-append">
                            <button class="btn btn-secondary" type="button"
                                onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $urlMenuGeneral }}').then(function(){ window.showToast && window.showToast('URL copiada', 'success'); });">
                                @lang('common.copy')
                            </button>
                        </div>
                    </div>

                    <div class="text-center">
                        <p class="text-muted small mb-2">
                            @lang('menu.general_menu_qr')
                        </p>
                        @php
                            $qrGeneralUrl =
                                'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' .
                                urlencode($urlMenuGeneral);
                        @endphp
                        <img src="{{ $qrGeneralUrl }}" alt="QR @lang('menu.general_menu')" class="img-fluid img-thumbnail mb-2"
                            id="qr-menu-general">
                        <div class="btn-group btn-group-sm mb-2" role="group">
                            <a href="{{ route('menu-admin.qr-general') }}" class="btn btn-primary">
                                <i class="fas fa-download mr-1"></i> @lang('common.download')
                            </a>
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="imprimirQrDesdeUrl('{{ $qrGeneralUrl }}')">
                                <i class="fas fa-print mr-1"></i> @lang('common.print')
                            </button>
                        </div>
                        <p class="text-muted small">
                            @lang('menu.qr_description')
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">@lang('menu.menu_by_table')</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        @lang('menu.table_menu_description')
                    </p>

                    @if ($mesas->isEmpty())
                        <p class="text-muted">@lang('menu.no_active_tables')</p>
                    @else
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 70px;">@lang('menu.tables')</th>
                                        <th>@lang('caja.url_label')</th>
                                        <th style="width: 90px;">@lang('caja.qr_label_header')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($mesas as $mesa)
                                        @php
                                            $urlMesa = route('menu.mesa', $mesa->id);
                                        @endphp
                                        <tr>
                                            <td>
                                                <span class="badge badge-primary">@lang('common.table')
                                                    {{ $mesa->numero }}</span>
                                            </td>
                                            <td>
                                                <div class="small text-truncate" style="max-width: 220px;">
                                                    {{ $urlMesa }}
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $qrMesaUrl =
                                                        'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' .
                                                        urlencode($urlMesa);
                                                @endphp
                                                <div class="btn-group btn-group-xs" role="group">
                                                    <a href="{{ $qrMesaUrl }}" target="_blank" rel="noopener"
                                                        class="btn btn-outline-secondary">
                                                        <i class="fas fa-qrcode"></i>
                                                    </a>
                                                    <a href="{{ route('menu-admin.qr-mesa', $mesa) }}"
                                                        class="btn btn-outline-primary">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-secondary"
                                                        onclick="imprimirQrDesdeUrl('{{ $qrMesaUrl }}')">
                                                        <i class="fas fa-print"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="alert alert-light border mt-2">
                <h5><i class="icon fas fa-info-circle"></i> @lang('menu.notes')</h5>
                <ul class="mb-0">
                    <li>@lang('menu.digital_menu_info')</li>
                    <li>@lang('menu.change_products_info')</li>
                </ul>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function imprimirQrDesdeUrl(url) {
            const ventana = window.open('', '_blank');
            if (!ventana) return;

            ventana.document.write(`
                <html>
                    <head>
                        <title>@lang('common.print') QR</title>
                        <style>
                            body { margin: 0; padding: 0; display:flex; align-items:center; justify-content:center; height:100vh; }
                            img { max-width: 90%; max-height: 90%; }
                        </style>
                    </head>
                    <body>
                        <img src="${url}" alt="@lang('caja.qr_label')" />
                    </body>
                </html>
            `);
            ventana.document.close();
            ventana.focus();
            ventana.onload = function() {
                ventana.print();
            };
        }
    </script>
@endpush

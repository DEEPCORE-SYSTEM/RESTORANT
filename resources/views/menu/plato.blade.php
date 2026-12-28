@extends('layouts.menu')

@section('title', $plato->nombre . ' - ' . __('menu.title'))

@section('header-right')
    @if ($plato->categoria)
        <a href="{{ route('menu.categoria', $plato->categoria) }}"
            class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 active:scale-95 transition-all shadow-sm">
            <span aria-hidden="true">‹</span>
            {{ $plato->categoria->nombre }}
        </a>
    @else
        <a href="{{ route('menu.index') }}"
            class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 active:scale-95 transition-all shadow-sm">
            <span aria-hidden="true">‹</span>
            @lang('menu.title')
        </a>
    @endif
@endsection

@section('content')
    <section class="space-y-4">
        <article class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            @if ($plato->imagen)
                <div class="relative aspect-4/3 w-full overflow-hidden bg-gray-100">
                    <img src="{{ str_starts_with($plato->imagen, 'data:') ? $plato->imagen : asset($plato->imagen) }}"
                        alt="{{ $plato->nombre }}" class="h-full w-full object-cover" fetchpriority="high"
                        onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'600\' height=\'400\'%3E%3Crect fill=\'%23F3F4F6\' width=\'600\' height=\'400\'/%3E%3Ctext fill=\'%236B7280\' font-family=\'sans-serif\' font-size=\'16\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3E{{ __('caja.without_image') }}%3C/text%3E%3C/svg%3E';">
                </div>
            @endif

            <div class="p-4 sm:p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1 flex-1">
                        @if ($plato->categoria)
                            <p class="text-[10px] uppercase tracking-wider text-orange-500 font-semibold">
                                {{ $plato->categoria->nombre }}
                            </p>
                        @endif
                        <h1 class="text-xl font-bold text-gray-900 leading-tight">
                            {{ $plato->nombre }}
                        </h1>
                    </div>

                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <span class="text-xl font-bold text-orange-500">
                            S/{{ number_format($plato->precio, 2) }}
                        </span>
                        @if ($plato->mostrar_stock && $plato->mensaje_stock)
                            @if ($plato->badge_stock_class === 'rose')
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-medium bg-pink-100 text-pink-600 border border-pink-200">
                                    {{ $plato->mensaje_stock }}
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-medium bg-green-100 text-green-600 border border-green-200">
                                    {{ $plato->mensaje_stock }}
                                </span>
                            @endif
                        @endif
                        @if (!$plato->disponible || !$plato->activo)
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-medium bg-pink-100 text-pink-600 border border-pink-200">
                                @lang('productos.not_available')
                            </span>
                        @endif
                    </div>
                </div>

                @if (!empty($plato->descripcion))
                    @php

                        $lineasDescripcion = array_filter(
                            array_map('trim', preg_split('/\r\n|\r|\n/', $plato->descripcion)),
                        );
                    @endphp

                    <div class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-start gap-3">
                            <div
                                class="mt-0.5 h-7 w-7 rounded-lg flex items-center justify-center bg-gradient-to-br from-orange-500 to-pink-500">
                                <span class="text-xs font-bold text-white">i</span>
                            </div>
                            <div class="space-y-1.5 flex-1">
                                <p class="text-[10px] uppercase tracking-wider text-orange-500 font-semibold">
                                    @lang('caja.description_label')
                                </p>

                                @if (count($lineasDescripcion) > 1)
                                    <ul class="list-disc list-inside text-sm text-gray-700 space-y-1">
                                        @foreach ($lineasDescripcion as $linea)
                                            <li>{{ $linea }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-sm leading-relaxed whitespace-pre-line text-gray-700">
                                        {{ $plato->descripcion }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if (!empty($plato->etiquetas))
                    @php
                        $tags = array_filter(array_map('trim', explode(',', $plato->etiquetas)));
                    @endphp
                    @if (!empty($tags))
                        <div class="pt-3 border-t border-gray-200 mt-3">
                            <p class="text-xs font-semibold mb-2 text-gray-700">
                                @lang('caja.tags_label')
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($tags as $tag)
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-medium bg-pink-100 text-pink-600 border border-pink-200">
                                        {{ $tag }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </article>
    </section>
@endsection

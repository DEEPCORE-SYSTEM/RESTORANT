@extends('layouts.menu')

@section('title', __('menu.digital_menu') . ' - ' . $categoria->nombre)

@section('header-right')
    <a href="{{ route('menu.index') }}"
        class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 active:scale-95 transition-all shadow-sm">
        <span aria-hidden="true">‹</span>
        @lang('caja.back_label')
    </a>
@endsection

@section('content')
    <section class="space-y-4">
        <header class="space-y-1">
            <p class="text-[10px] uppercase tracking-wider text-orange-500 font-semibold">
                @lang('menu.title')
            </p>
            <h1 class="text-xl font-bold text-gray-900">
                {{ $categoria->nombre }}
            </h1>

            @if (!empty($categoria->descripcion))
                <p class="text-sm text-gray-600 mt-1">
                    {{ $categoria->descripcion }}
                </p>
            @endif
        </header>

        @if ($platos->isEmpty())
            <div class="text-center py-10 bg-white rounded-xl border border-gray-200">
                <p class="text-sm text-gray-600">
                    @lang('caja.no_dishes_available_category')
                </p>
            </div>
        @else
            <div class="mt-3 space-y-3">
                @foreach ($platos as $plato)
                    <a href="{{ route('menu.plato', $plato) }}"
                        class="group bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md hover:border-orange-300 transition-all active:scale-[0.99] overflow-hidden">
                        <div class="flex gap-3 p-3">
                            @if ($plato->imagen)
                                <div
                                    class="relative h-24 w-24 shrink-0 overflow-hidden rounded-lg bg-gray-100 border border-gray-200">
                                    <img src="{{ str_starts_with($plato->imagen, 'data:') ? $plato->imagen : asset($plato->imagen) }}"
                                        alt="{{ $plato->nombre }}"
                                        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        loading="{{ $loop->iteration <= 4 ? 'eager' : 'lazy' }}"
                                        onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'120\' height=\'120\'%3E%3Crect fill=\'%23F3F4F6\' width=\'120\' height=\'120\'/%3E%3Ctext fill=\'%236B7280\' font-family=\'sans-serif\' font-size=\'12\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3ESin imagen%3C/text%3E%3C/svg%3E';">
                                </div>
                            @else
                                <div
                                    class="h-24 w-24 shrink-0 rounded-lg bg-gray-100 border border-gray-200 flex items-center justify-center text-xs text-gray-500 font-medium">
                                    @lang('caja.without_image')
                                </div>
                            @endif

                            <div class="flex-1 min-w-0 flex flex-col gap-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-sm font-bold text-gray-900 leading-snug line-clamp-2">
                                            {{ $plato->nombre }}
                                        </h2>

                                        @if (!empty($plato->descripcion))
                                            <p class="mt-0.5 text-xs text-gray-600 leading-snug line-clamp-2">
                                                {{ $plato->descripcion }}
                                            </p>
                                        @endif

                                        @if (!empty($plato->etiquetas))
                                            @php
                                                $tags = array_filter(
                                                    array_map('trim', explode(',', $plato->etiquetas)),
                                                );
                                            @endphp
                                            @if (!empty($tags))
                                                <div class="mt-1.5 flex flex-wrap gap-1">
                                                    @foreach ($tags as $tag)
                                                        <span
                                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium bg-pink-100 text-pink-600 border border-pink-200">
                                                            {{ $tag }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endif
                                    </div>

                                    <div class="flex flex-col items-end gap-1 shrink-0">
                                        <span class="text-base font-bold text-orange-500">
                                            S/{{ number_format($plato->precio, 2) }}
                                        </span>
                                        @if ($plato->mostrar_stock && $plato->mensaje_stock)
                                            @if ($plato->badge_stock_class === 'rose')
                                                <span
                                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium bg-pink-100 text-pink-600 border border-pink-200">
                                                    {{ $plato->mensaje_stock }}
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium bg-green-100 text-green-600 border border-green-200">
                                                    {{ $plato->mensaje_stock }}
                                                </span>
                                            @endif
                                        @endif
                                        <span
                                            class="inline-flex items-center gap-1 text-xs text-gray-500 group-hover:text-pink-600 transition-colors">
                                            @lang('caja.view_detail')
                                            <span aria-hidden="true">›</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection

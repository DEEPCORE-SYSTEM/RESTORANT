@extends('layouts.menu')

@section('title', __('menu.digital_menu'))

@section('content')
    <section class="space-y-4">
        @if (!empty($mesa))
            <div class="flex justify-between items-center">
                <h1 class="text-lg font-bold text-gray-900">
                    @lang('common.table') {{ $mesa }}
                </h1>
                <span
                    class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium bg-pink-100 text-pink-600 border border-pink-200">
                    @lang('caja.menu_at_table')
                </span>
            </div>
        @else
            <h1 class="text-xl font-bold text-gray-900">
                @lang('caja.explore_menu')
            </h1>
        @endif

        <p class="text-sm text-gray-600 leading-relaxed">
            @lang('caja.choose_category_see_dishes')
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
            @forelse ($categorias as $categoria)
                <a href="{{ route('menu.categoria', $categoria) }}"
                    class="group bg-white rounded-xl border border-gray-200 p-4 flex items-center justify-between gap-3 shadow-sm hover:shadow-md hover:border-orange-300 transition-all active:scale-[0.98]">
                    <div class="flex flex-col gap-1 flex-1 min-w-0">
                        <span class="text-[10px] uppercase tracking-wider text-orange-500 font-semibold">
                            @lang('caja.category_label')
                        </span>
                        <span class="text-base font-bold text-gray-900 leading-tight">
                            {{ $categoria->nombre }}
                        </span>
                        @if (!empty($categoria->descripcion))
                            <span class="text-xs text-gray-600 line-clamp-2 mt-0.5">
                                {{ $categoria->descripcion }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-col items-end gap-1.5 shrink-0">
                        <div
                            class="h-12 w-12 rounded-lg flex items-center justify-center bg-gradient-to-br from-orange-500 to-pink-500 shadow-sm group-hover:shadow-md transition-shadow">
                            @if (!empty($categoria->icono))
                                <span class="text-xl text-white" aria-hidden="true">
                                    {{ $categoria->icono }}
                                </span>
                            @else
                                <span class="text-sm font-bold text-white">
                                    {{ mb_substr($categoria->nombre, 0, 2, 'UTF-8') }}
                                </span>
                            @endif
                        </div>
                        <span
                            class="inline-flex items-center gap-1 text-xs font-medium text-pink-600 group-hover:text-pink-700 transition-colors">
                            @lang('caja.view_dishes')
                            <span aria-hidden="true">›</span>
                        </span>
                    </div>
                </a>
            @empty
                <div class="col-span-2 text-center py-10 bg-white rounded-xl border border-gray-200">
                    <p class="text-sm text-gray-600">
                        @lang('caja.no_categories_configured_digital_menu')
                    </p>
                </div>
            @endforelse
        </div>
    </section>
@endsection

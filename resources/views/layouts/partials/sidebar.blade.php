<aside class="main-sidebar sidebar-dark-primary">
    @php
        $logo = \App\Models\Configuracion::obtener('logo');
        $esArchivo = $logo && strpos($logo, 'storage/') === 0;
        $logoUrl = $logo ? ($esArchivo ? asset($logo) : $logo) : null;
        $appName = \App\Models\Configuracion::obtener('nombre_restaurante') ?? __('common.app_name');
    @endphp

    <a href="{{ route('mesas.index') }}" class="brand-link d-flex align-items-center">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" alt="logo"
                 class="brand-image img-circle"
                 style="width:34px;height:34px;object-fit:cover;margin-right:.75rem;flex-shrink:0;"
                 onerror="this.style.display='none';">
        @else
            <span class="sidebar-brand-icon">
                <i class="fas fa-pizza-slice"></i>
            </span>
        @endif
        <span>
            <span class="brand-text-main">{{ $appName }}</span>
            <span class="brand-text-sub">Sistema POS</span>
        </span>
    </a>

    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">

                {{-- OPERACIONES --}}
                @canany(['ver dashboard', 'ver mesas', 'ver cocina', 'ver barra', 'ver caja'])
                    <li class="nav-section-label">@lang('menu.operations')</li>

                    @can('ver dashboard')
                        <li class="nav-item">
                            <a href="{{ route('dashboard.index') }}"
                               class="nav-link {{ request()->routeIs('dashboard.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-chart-pie"></i>
                                <p>@lang('menu.home')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver mesas')
                        <li class="nav-item">
                            <a href="{{ route('mesas.index') }}"
                               class="nav-link {{ request()->routeIs('mesas.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-table"></i>
                                <p>@lang('menu.tables')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver cocina')
                        <li class="nav-item">
                            <a href="{{ route('cocina.index') }}"
                               class="nav-link {{ request()->routeIs('cocina.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-fire"></i>
                                <p>@lang('menu.kitchen')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver barra')
                        <li class="nav-item">
                            <a href="{{ route('barra.index') }}"
                               class="nav-link {{ request()->routeIs('barra.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-glass-martini-alt"></i>
                                <p>@lang('menu.bar')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver caja')
                        <li class="nav-item {{ request()->routeIs('caja.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('caja.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-cash-register"></i>
                                <p>@lang('menu.cash_register')<i class="fas fa-angle-left right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('caja.index') }}"
                                       class="nav-link {{ request()->routeIs('caja.index') || request()->routeIs('caja.venta-para-llevar') || request()->routeIs('caja.pago') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>@lang('menu.pos')</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('caja.historial') }}"
                                       class="nav-link {{ request()->routeIs('caja.historial') || request()->routeIs('caja.show-turno') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>@lang('menu.cash_history')</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('gastos.index') }}"
                                       class="nav-link {{ request()->routeIs('gastos.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>@lang('menu.expenses')</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endcan
                @endcanany

                {{-- CATÁLOGO --}}
                @canany(['ver productos', 'ver categorias', 'ver inventario', 'ver compras'])
                    <li class="nav-section-label">@lang('menu.catalog')</li>

                    @can('ver productos')
                        <li class="nav-item">
                            <a href="{{ route('productos.index') }}"
                               class="nav-link {{ request()->routeIs('productos.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-box"></i>
                                <p>@lang('menu.products')</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('menu-admin.index') }}"
                               class="nav-link {{ request()->routeIs('menu-admin.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-qrcode"></i>
                                <p>@lang('menu.public_menu')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver categorias')
                        <li class="nav-item">
                            <a href="{{ route('categorias.index') }}"
                               class="nav-link {{ request()->routeIs('categorias.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tags"></i>
                                <p>@lang('menu.categories')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver inventario')
                        <li class="nav-item">
                            <a href="{{ route('inventario.index') }}"
                               class="nav-link {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-warehouse"></i>
                                <p>@lang('menu.inventory')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver compras')
                        <li class="nav-item">
                            <a href="{{ route('compras.index') }}"
                               class="nav-link {{ request()->routeIs('compras.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-shopping-cart"></i>
                                <p>@lang('menu.purchases')</p>
                            </a>
                        </li>
                    @endcan
                @endcanany

                {{-- GESTIÓN --}}
                @canany(['ver reportes', 'ver usuarios', 'ver clientes', 'ver proveedores'])
                    <li class="nav-section-label">@lang('menu.management')</li>

                    @can('ver reportes')
                        <li class="nav-item">
                            <a href="{{ route('reportes.index') }}"
                               class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-chart-bar"></i>
                                <p>@lang('menu.reports')</p>
                            </a>
                        </li>
                    @endcan

                    @can('ver usuarios')
                        <li class="nav-item {{ request()->routeIs('usuarios.*') || request()->routeIs('usuarios.roles.*') ? 'menu-open' : '' }}">
                            <a href="#"
                               class="nav-link {{ request()->routeIs('usuarios.*') || request()->routeIs('usuarios.roles.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-users-cog"></i>
                                <p>@lang('menu.users')<i class="fas fa-angle-left right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('usuarios.index') }}"
                                       class="nav-link {{ request()->routeIs('usuarios.index') || request()->routeIs('usuarios.create') || request()->routeIs('usuarios.edit') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>@lang('menu.users')</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('usuarios.roles.index') }}"
                                       class="nav-link {{ request()->routeIs('usuarios.roles.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>@lang('menu.roles_permissions')</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endcan

                    @canany(['ver clientes', 'ver proveedores'])
                        <li class="nav-item {{ request()->routeIs('clientes.*') || request()->routeIs('proveedores.*') ? 'menu-open' : '' }}">
                            <a href="#"
                               class="nav-link {{ request()->routeIs('clientes.*') || request()->routeIs('proveedores.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-address-book"></i>
                                <p>@lang('menu.contacts')<i class="fas fa-angle-left right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @can('ver clientes')
                                    <li class="nav-item">
                                        <a href="{{ route('clientes.index') }}"
                                           class="nav-link {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>@lang('menu.clients')</p>
                                        </a>
                                    </li>
                                @endcan
                                @can('ver proveedores')
                                    <li class="nav-item">
                                        <a href="{{ route('proveedores.index') }}"
                                           class="nav-link {{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>@lang('menu.suppliers')</p>
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany
                @endcanany

                {{-- CONFIGURACIÓN --}}
                @can('ver configuracion')
                    <li class="nav-section-label">@lang('menu.configuration')</li>
                    <li class="nav-item {{ request()->routeIs('configuracion.*') || request()->routeIs('facturas.probar-electronica') || request()->routeIs('facturas.procesar-prueba-electronica') ? 'menu-open' : '' }}">
                        <a href="#"
                           class="nav-link {{ request()->routeIs('configuracion.*') || request()->routeIs('facturas.probar-electronica') || request()->routeIs('facturas.procesar-prueba-electronica') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>@lang('menu.configuration')<i class="fas fa-angle-left right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('configuracion.index') }}"
                                   class="nav-link {{ request()->routeIs('configuracion.*') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>@lang('menu.configuration')</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('facturas.probar-electronica') }}"
                                   class="nav-link {{ request()->routeIs('facturas.probar-electronica') || request()->routeIs('facturas.procesar-prueba-electronica') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Facturación Electrónica</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan

            </ul>
        </nav>
    </div>
</aside>

<nav class="main-header navbar navbar-expand navbar-white navbar-light">

    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto">
        @can('ver caja')
            <li class="nav-item dropdown" id="cajaNotifDropdown">
                <a class="nav-link caja-notif-trigger" data-toggle="dropdown" href="#"
                    title="@lang('caja.notifications_title')" aria-label="@lang('caja.notifications_title')">
                    <i class="far fa-bell"></i>
                    <span class="caja-realtime-dot" id="cajaRealtimeStatusDot" title="@lang('caja.realtime_connecting')"></span>
                    <span class="badge badge-danger navbar-badge" id="cajaNotifBadge" style="display: none;">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right caja-notif-menu">
                    <div class="dropdown-header d-flex align-items-center justify-content-between px-3 py-2">
                        <span class="font-weight-bold">
                            <i class="fas fa-bell mr-1 text-primary"></i>@lang('caja.notifications_title')
                        </span>
                        <span class="badge badge-light border" id="cajaRealtimeStatusLabel">@lang('caja.realtime_connecting')</span>
                    </div>
                    <div class="dropdown-divider my-0"></div>
                    <div id="cajaNotifList" class="caja-notif-list">
                        <div class="caja-notif-empty text-center text-muted py-4 px-3">
                            <i class="far fa-bell-slash d-block mb-2"></i>
                            <small>@lang('caja.no_recent_notifications')</small>
                        </div>
                    </div>
                    <div class="dropdown-divider my-0"></div>
                    <div class="d-flex justify-content-between align-items-center px-3 py-2">
                        <a href="{{ route('caja.index') }}" class="small font-weight-bold">
                            <i class="fas fa-cash-register mr-1"></i>@lang('caja.cash_label')
                        </a>
                        <button type="button" class="btn btn-link btn-xs p-0 text-muted" id="btnMarcarTodasLeidas">
                            <i class="fas fa-check-double mr-1"></i>@lang('caja.mark_all_read')
                        </button>
                    </div>
                </div>
            </li>
        @endcan

        {{-- Selector de idioma --}}
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" title="@lang('common.language')">
                <i class="fas fa-globe"></i>
                <span class="d-none d-md-inline ml-1">{{ strtoupper(app()->getLocale()) }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="{{ route('locale.change', 'es') }}"
                    class="dropdown-item {{ app()->getLocale() === 'es' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.spanish')
                </a>
                <a href="{{ route('locale.change', 'en') }}"
                    class="dropdown-item {{ app()->getLocale() === 'en' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.english')
                </a>
                <a href="{{ route('locale.change', 'ar') }}"
                    class="dropdown-item {{ app()->getLocale() === 'ar' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.arabic')
                </a>
                <a href="{{ route('locale.change', 'fr') }}"
                    class="dropdown-item {{ app()->getLocale() === 'fr' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.french')
                </a>
                <a href="{{ route('locale.change', 'pt') }}"
                    class="dropdown-item {{ app()->getLocale() === 'pt' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.portuguese')
                </a>
                <a href="{{ route('locale.change', 'zh') }}"
                    class="dropdown-item {{ app()->getLocale() === 'zh' ? 'active' : '' }}">
                    <i class="fas fa-flag mr-2"></i> @lang('common.chinese')
                </a>
            </div>
        </li>

        @auth
            @php
                $user = Auth::user();
                $fotoUrl = $user->foto ? asset($user->foto) : null;
            @endphp
            <li class="nav-item dropdown user-menu">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    @if ($fotoUrl)
                        <img src="{{ $fotoUrl }}" class="user-image user-avatar-nav" alt="{{ $user->name }}"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                        <i class="far fa-user d-none"></i>
                    @else
                        <i class="far fa-user"></i>
                    @endif
                    <span class="d-none d-md-inline">{{ $user->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <li class="user-header bg-primary user-header-center">
                        @if ($fotoUrl)
                            <img src="{{ $fotoUrl }}" class="img-circle user-avatar-dropdown" alt="{{ $user->name }}"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <i class="fas fa-user-circle d-none user-avatar-icon"></i>
                        @else
                            <i class="fas fa-user-circle user-avatar-icon"></i>
                        @endif
                        <p>
                            {{ $user->name }}
                            <small>{{ $primer_rol_nombre ?? __('common.no_role') }}</small>
                        </p>
                    </li>
                    <li class="user-body">
                        <div class="row">
                            <div class="col-12 text-center">
                                <a href="{{ route('perfil.show') }}" class="btn btn-default btn-flat">
                                    <i class="fas fa-user mr-2"></i> @lang('perfil.my_profile')
                                </a>
                            </div>
                        </div>
                    </li>
                    <li class="user-footer">
                        <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn btn-default btn-flat float-right">
                                <i class="fas fa-sign-out-alt mr-2"></i> @lang('common.logout')
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        @endauth
    </ul>
</nav>

<nav class="main-header navbar navbar-expand navbar-white navbar-light">

    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto">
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
                        <img src="{{ $fotoUrl }}" class="user-image" alt="{{ $user->name }}"
                            style="float: left; width: 2rem; height: 2rem; margin-right: 0.5rem;"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                        <i class="far fa-user d-none"></i>
                    @else
                        <i class="far fa-user"></i>
                    @endif
                    <span class="d-none d-md-inline">{{ $user->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <li class="user-header bg-primary" style="text-align: center;">
                        @if ($fotoUrl)
                            <img src="{{ $fotoUrl }}" class="img-circle" alt="{{ $user->name }}"
                                style="width: 90px; height: 90px; object-fit: cover; border: 3px solid rgba(255,255,255,0.2);"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                            <i class="fas fa-user-circle d-none" style="font-size: 90px; color: rgba(255,255,255,0.8);"></i>
                        @else
                            <i class="fas fa-user-circle" style="font-size: 90px; color: rgba(255,255,255,0.8);"></i>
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

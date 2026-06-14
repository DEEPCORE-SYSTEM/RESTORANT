@extends('layouts.app')

@section('title')
    @lang('usuarios.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('usuarios.list_title')</h3>
            <div class="card-tools">
                <a href="{{ route('usuarios.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i>@lang('usuarios.new_user')
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('usuarios.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('usuarios.search_placeholder')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-2 mb-2">
                            <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>@lang('productos.name')</th>
                                    <th>@lang('usuarios.email')</th>
                                    <th>@lang('usuarios.role')</th>
                                    <th>@lang('common.status')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($usuarios as $usuario)
                                    <tr>
                                        <td>{{ $usuario->id }}</td>
                                        <td>{{ $usuario->name }}</td>
                                        <td>{{ $usuario->email }}</td>
                                        <td>
                                            <span
                                                class="badge badge-info">{{ $usuario->primer_rol->name ?? null ? ucfirst($usuario->primer_rol->name) : __('common.no_role') }}</span>
                                        </td>
                                        <td>
                                            @if ($usuario->activo)
                                                <span class="badge badge-success">@lang('common.active')</span>
                                            @else
                                                <span class="badge badge-danger">@lang('common.inactive')</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-sm btn-info">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if ($usuario->id !== auth()->id())
                                                <form action="{{ route('usuarios.destroy', $usuario) }}" method="POST"
                                                    style="display: inline-block;"
                                                    onsubmit="return confirm('{{ __('usuarios.delete_confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">
                                            <p class="text-muted">@lang('usuarios.no_users')</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $usuarios->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

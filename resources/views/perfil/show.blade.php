@extends('layouts.app')

@section('title')
    @lang('perfil.my_profile')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user mr-2"></i>
                        @lang('perfil.my_profile')
                    </h3>

                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle mr-2"></i>
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            @if ($user->foto)
                                <img src="{{ asset($user->foto) }}" alt="{{ $user->name }}"
                                    style="width: 200px; height: 200px; object-fit: cover; border-radius: 50%; border: 4px solid #007bff;"
                                    class="img-thumbnail">
                            @else
                                <i class="fas fa-user-circle" style="font-size: 200px; color: #6c757d;"></i>
                            @endif
                        </div>
                        <div class="col-md-8">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">@lang('productos.name')</th>
                                    <td>{{ $user->name }}</td>
                                </tr>
                                <tr>
                                    <th>@lang('usuarios.email')</th>
                                    <td>{{ $user->email }}</td>
                                </tr>
                                <tr>
                                    <th>@lang('usuarios.role')</th>
                                    <td>
                                        @if ($user->primer_rol)
                                            <span class="badge badge-info">{{ ucfirst($user->primer_rol->name) }}</span>
                                        @else
                                            <span class="text-muted">@lang('common.no_role')</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>@lang('common.status')</th>
                                    <td>
                                        @if ($user->activo)
                                            <span class="badge badge-success">@lang('common.active')</span>
                                        @else
                                            <span class="badge badge-danger">@lang('common.inactive')</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>@lang('common.date')</th>
                                    <td>{{ $user->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('perfil.edit') }}" class="btn btn-primary">
                        <i class="fas fa-edit mr-1"></i>
                        @lang('common.edit')
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection


<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Role::with('permissions')
            ->withCount(['permissions', 'users']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $orden = $request->get('orden', 'name');
        $direccion = $request->get('direccion', 'asc');
        $query->orderBy($orden, $direccion);

        $roles = $query->paginate(15)->appends($request->except('page'));

        return view('roles.index', compact('roles'));
    }

    
    public function create()
    {
        $permisos = Permission::orderBy('name')->get();
        return view('roles.create', compact('permisos'));
    }

    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $rol = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        if ($request->has('permissions')) {
            $permisos = Permission::whereIn('id', $request->permissions)->get();
            $rol->syncPermissions($permisos);
        }

        AuditoriaService::registrar(
            'crear_rol',
            'roles',
            $rol->id,
            "Rol {$rol->name} creado"
        );

        return redirect()->route('usuarios.roles.index')->with('success', __('common.role_created'));
    }

    
    public function edit(Role $role)
    {
        $permisos = Permission::orderBy('name')->get();
        $rolPermisos = $role->permissions->pluck('id')->toArray();

        $usuariosConRol = \App\Models\User::role($role->name)->get();
        $role->usuarios_count = $usuariosConRol->count();
        
        return view('roles.edit', compact('role', 'permisos', 'rolPermisos', 'usuariosConRol'));
    }

    
    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update([
            'name' => $request->name,
        ]);

        if ($request->has('permissions')) {
            $permisos = Permission::whereIn('id', $request->permissions)->get();
            $role->syncPermissions($permisos);
        } else {
            $role->syncPermissions([]);
        }

        AuditoriaService::registrar(
            'actualizar_rol',
            'roles',
            $role->id,
            "Rol {$role->name} actualizado"
        );

        return redirect()->route('usuarios.roles.index')->with('success', __('common.role_updated'));
    }

    
    public function destroy(Role $role)
    {
        $usersWithRole = \App\Models\User::role($role->name)->count();
        if ($usersWithRole > 0) {
            return back()->withErrors(['error' => __('common.role_has_users')]);
        }

        $nombre = $role->name;
        $role->delete();

        AuditoriaService::registrar(
            'eliminar_rol',
            'roles',
            null,
            "Rol {$nombre} eliminado"
        );

        return redirect()->route('usuarios.roles.index')->with('success', __('common.role_deleted'));
    }
}


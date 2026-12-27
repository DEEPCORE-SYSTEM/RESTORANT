<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesController extends Controller
{
    private const COLUMNAS_ORDEN = ['id', 'name', 'created_at', 'permissions_count', 'users_count'];

    public function index(Request $request)
    {
        $query = Role::with('permissions')
            ->withCount(['permissions', 'users']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $orden = $request->get('orden', 'name');
        if (!in_array($orden, self::COLUMNAS_ORDEN, true)) {
            $orden = 'name';
        }
        $direccion = strtolower((string) $request->get('direccion', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($orden, $direccion);

        $roles = $query->paginate(15)->appends($request->except('page'));

        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        $permisos = $this->obtenerPermisosAsignables();
        return view('roles.create', compact('permisos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if (!Auth::user()->isAdministrador() && strtolower($request->name) === 'administrador') {
            abort(403, 'No tienes permisos para crear este rol.');
        }

        $permissionIds = $request->input('permissions', []);
        if (!$this->puedeAsignarPermisos($permissionIds)) {
            abort(403, 'No puedes asignar permisos que no posees.');
        }

        $rol = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        if (!empty($permissionIds)) {
            $permisos = Permission::whereIn('id', $permissionIds)->get();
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
        if (!$this->puedeGestionarRol($role)) {
            abort(403, 'No tienes permisos para editar este rol.');
        }

        $permisos = $this->obtenerPermisosAsignables();
        $rolPermisos = $role->permissions->pluck('id')->toArray();

        $usuariosConRol = \App\Models\User::role($role->name)->get();
        $role->usuarios_count = $usuariosConRol->count();

        return view('roles.edit', compact('role', 'permisos', 'rolPermisos', 'usuariosConRol'));
    }

    public function update(Request $request, Role $role)
    {
        if (!$this->puedeGestionarRol($role)) {
            abort(403, 'No tienes permisos para modificar este rol.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if (strtolower($role->name) === 'administrador' && strtolower($request->name) !== 'administrador') {
            return back()->withErrors(['name' => 'No se puede renombrar el rol administrador.']);
        }

        if (!Auth::user()->isAdministrador() && strtolower($request->name) === 'administrador') {
            abort(403, 'No tienes permisos para usar este nombre de rol.');
        }

        $permissionIds = $request->input('permissions', []);
        if (!$this->puedeAsignarPermisos($permissionIds)) {
            abort(403, 'No puedes asignar permisos que no posees.');
        }

        $role->update([
            'name' => $request->name,
        ]);

        if (!empty($permissionIds)) {
            $permisos = Permission::whereIn('id', $permissionIds)->get();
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
        if (strtolower($role->name) === 'administrador') {
            return back()->withErrors(['error' => 'No se puede eliminar el rol administrador.']);
        }

        if (!$this->puedeGestionarRol($role)) {
            abort(403, 'No tienes permisos para eliminar este rol.');
        }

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

    private function obtenerPermisosAsignables()
    {
        if (Auth::user()->isAdministrador()) {
            return Permission::orderBy('name')->get();
        }

        return Auth::user()->getAllPermissions()->sortBy('name')->values();
    }

    private function puedeGestionarRol(Role $role): bool
    {
        if (Auth::user()->isAdministrador()) {
            return true;
        }

        if (strtolower($role->name) === 'administrador') {
            return false;
        }

        $permisosActor = Auth::user()->getAllPermissions()->pluck('id');
        return $role->permissions()->pluck('id')->diff($permisosActor)->isEmpty();
    }

    private function puedeAsignarPermisos(array $permissionIds): bool
    {
        if (Auth::user()->isAdministrador()) {
            return true;
        }

        $permisosActor = Auth::user()->getAllPermissions()->pluck('id')->map(fn ($id) => (int) $id);
        $solicitados = collect($permissionIds)->map(fn ($id) => (int) $id);

        return $solicitados->diff($permisosActor)->isEmpty();
    }
}


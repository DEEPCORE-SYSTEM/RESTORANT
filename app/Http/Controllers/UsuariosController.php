<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UsuariosController extends Controller
{
    
    public function index(Request $request): View
    {
        $usuarios = User::with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhereHas('roles', function ($q2) use ($search) {
                            $q2->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        foreach ($usuarios as $usuario) {
            $usuario->primer_rol = $usuario->roles->first();
        }

        return view('usuarios.index', compact('usuarios'));
    }

    
    public function create(): View
    {
        $roles = $this->obtenerRolesAsignables();
        return view('usuarios.create', compact('roles'));
    }

    
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $rol = Role::findOrFail($validated['role_id']);

        if (!$this->puedeAsignarRol($rol)) {
            abort(403, 'No tienes permisos para asignar este rol.');
        }

        DB::beginTransaction();

        try {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'activo' => isset($validated['activo']) ? (bool)$validated['activo'] : false,
            ];

            $fotoFile = $request->file('foto');
            if ($fotoFile !== null) {
                $data['foto'] = $this->handleFotoUpload($fotoFile);
            }

            $usuario = User::create($data);
            $usuario->assignRole($rol);

            AuditoriaService::registrar(
                'crear_usuario',
                'users',
                $usuario->id,
                "Usuario {$usuario->name} creado"
            );

            DB::commit();

            return redirect()->route('usuarios.index')
                ->with('success', __('usuarios.created'));
        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($data['foto'])) {
                $this->deleteFotoIfExists($data['foto']);
            }

            Log::error('Error al crear usuario', ['error' => $e->getMessage()]);

            return back()
                ->withInput()
                ->withErrors(['error' => 'Ocurrió un error al crear el usuario.']);
        }
    }

    
    public function edit(User $usuario): View
    {
        if (!$this->puedeGestionarUsuario($usuario)) {
            abort(403, 'No tienes permisos para editar este usuario.');
        }

        $usuario->load('roles');
        $usuario->primer_rol_id = $usuario->roles->first()->id ?? null;

        $roles = $this->obtenerRolesAsignables();
        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    
    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        if (!$this->puedeGestionarUsuario($usuario)) {
            abort(403, 'No tienes permisos para modificar este usuario.');
        }

        $validated = $request->validated();
        $rol = Role::findOrFail($validated['role_id']);

        if (!$this->puedeAsignarRol($rol)) {
            abort(403, 'No tienes permisos para asignar este rol.');
        }

        DB::beginTransaction();

        try {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'activo' => isset($validated['activo']) ? (bool)$validated['activo'] : false,
            ];

            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $fotoFile = $request->file('foto');
            if ($fotoFile !== null) {
                $this->deleteFotoIfExists($usuario->foto);
                $data['foto'] = $this->handleFotoUpload($fotoFile);
            }

            $usuario->update($data);
            $usuario->syncRoles([$rol]);

            AuditoriaService::registrar(
                'actualizar_usuario',
                'users',
                $usuario->id,
                "Usuario {$usuario->name} actualizado"
            );

            DB::commit();

            return redirect()->route('usuarios.index')
                ->with('success', __('usuarios.updated'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar usuario', ['usuario_id' => $usuario->id, 'error' => $e->getMessage()]);

            return back()
                ->withInput()
                ->withErrors(['error' => 'Ocurrió un error al actualizar el usuario.']);
        }
    }

    
    public function destroy(User $usuario): RedirectResponse
    {
        if (Auth::id() === $usuario->id) {
            return back()->withErrors(['error' => 'No puedes eliminar tu propio usuario']);
        }

        if (!$this->puedeGestionarUsuario($usuario)) {
            abort(403, 'No tienes permisos para eliminar este usuario.');
        }

        DB::beginTransaction();

        try {
            $nombre = $usuario->name;

            $this->deleteFotoIfExists($usuario->foto);

            $usuario->delete();

            AuditoriaService::registrar(
                'eliminar_usuario',
                'users',
                null,
                "Usuario {$nombre} eliminado"
            );

            DB::commit();

            return redirect()->route('usuarios.index')
                ->with('success', __('usuarios.deleted'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al eliminar usuario', ['usuario_id' => $usuario->id, 'error' => $e->getMessage()]);

            return back()
                ->withErrors(['error' => 'Ocurrió un error al eliminar el usuario.']);
        }
    }

    private function obtenerRolesAsignables()
    {
        $query = Role::with('permissions')->orderBy('name');

        if (Auth::user()->isAdministrador()) {
            return $query->get();
        }

        $permisosActor = Auth::user()->getAllPermissions()->pluck('id');

        return $query->where('name', '!=', 'administrador')->get()->filter(function (Role $rol) use ($permisosActor) {
            return $rol->permissions->pluck('id')->diff($permisosActor)->isEmpty();
        })->values();
    }

    private function puedeGestionarUsuario(User $objetivo): bool
    {
        if (Auth::user()->isAdministrador()) {
            return true;
        }

        return !$objetivo->isAdministrador();
    }

    private function puedeAsignarRol(Role $rol): bool
    {
        if (Auth::user()->isAdministrador()) {
            return true;
        }

        if (strtolower($rol->name) === 'administrador') {
            return false;
        }

        $permisosActor = Auth::user()->getAllPermissions()->pluck('id');
        return $rol->permissions()->pluck('id')->diff($permisosActor)->isEmpty();
    }

    private function handleFotoUpload($foto): string
    {
        $extension = $foto->extension() ?: 'jpg';
        $nombreFoto = Str::uuid() . '.' . $extension;
        $ruta = $foto->storeAs('usuarios', $nombreFoto, 'public');

        return 'storage/' . $ruta;
    }

    
    private function deleteFotoIfExists(?string $fotoPath): void
    {
        if (!$fotoPath) {
            return;
        }

        $storagePath = str_replace('storage/', '', $fotoPath);
        
        if (Storage::disk('public')->exists($storagePath)) {
            Storage::disk('public')->delete($storagePath);
        }
    }
}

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
use Illuminate\Support\Facades\Storage;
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
        $roles = Role::orderBy('name')->get();
        return view('usuarios.create', compact('roles'));
    }

    
    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $validated = $request->validated();
            
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'activo' => isset($validated['activo']) ? (bool)$validated['activo'] : false,
            ];

            $fotoFile = null;
            if (method_exists($request, 'file')) {
                
                $fotoFile = call_user_func([$request, 'file'], 'foto');
            }
            if ($fotoFile !== null) {
                $data['foto'] = $this->handleFotoUpload($fotoFile);
            }

            $usuario = User::create($data);

            $rol = Role::find($validated['role_id']);
            if ($rol) {
                $usuario->assignRole($rol);
            }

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

            if (isset($data['foto']) && Storage::disk('public')->exists($data['foto'])) {
                Storage::disk('public')->delete($data['foto']);
            }

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el usuario: ' . $e->getMessage()]);
        }
    }

    
    public function edit(User $usuario): View
    {
        $usuario->load('roles');
        $usuario->primer_rol_id = $usuario->roles->first()->id ?? null;
        
        $roles = Role::orderBy('name')->get();
        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    
    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $validated = $request->validated();
            
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'activo' => isset($validated['activo']) ? (bool)$validated['activo'] : false,
            ];

            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $fotoFile = null;
            if (method_exists($request, 'file')) {
                
                $fotoFile = call_user_func([$request, 'file'], 'foto');
            }
            if ($fotoFile !== null) {

                $this->deleteFotoIfExists($usuario->foto);

                $data['foto'] = $this->handleFotoUpload($fotoFile);
            }

            $usuario->update($data);

            $rol = Role::find($validated['role_id']);
            if ($rol) {
                $usuario->syncRoles([$rol]);
            }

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

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el usuario: ' . $e->getMessage()]);
        }
    }

    
    public function destroy(User $usuario): RedirectResponse
    {
        if (Auth::id() === $usuario->id) {
            return back()->withErrors(['error' => 'No puedes eliminar tu propio usuario']);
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

            return back()
                ->withErrors(['error' => 'Error al eliminar el usuario: ' . $e->getMessage()]);
        }
    }

    
    private function handleFotoUpload($foto): string
    {
        $nombreFoto = time() . '_' . $foto->getClientOriginalName();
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

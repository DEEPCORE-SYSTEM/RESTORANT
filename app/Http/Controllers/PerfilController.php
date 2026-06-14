<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePerfilRequest;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();
        $user->load('roles');
        $user->primer_rol = $user->roles->first();
        
        return view('perfil.show', compact('user'));
    }

    public function edit(): View
    {
        $user = Auth::user();
        
        return view('perfil.edit', compact('user'));
    }

    public function update(UpdatePerfilRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $user = Auth::user();
            $validated = $request->validated();
            
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $fotoFile = null;
            if (method_exists($request, 'file')) {
                $fotoFile = call_user_func([$request, 'file'], 'foto');
            }
            if ($fotoFile !== null) {
                // Eliminar foto anterior si existe
                if ($user->foto) {
                    $rutaAnterior = str_replace('storage/', '', $user->foto);
                    if (Storage::disk('public')->exists($rutaAnterior)) {
                        Storage::disk('public')->delete($rutaAnterior);
                    }
                }

                $nombreFoto = time() . '_' . $fotoFile->getClientOriginalName();
                $ruta = $fotoFile->storeAs('usuarios', $nombreFoto, 'public');
                $data['foto'] = 'storage/' . $ruta;
            }

            $user->update($data);

            AuditoriaService::registrar(
                'actualizar_perfil',
                'users',
                $user->id,
                "Perfil actualizado por " . $user->name
            );

            DB::commit();

            return redirect()->route('perfil.show')
                ->with('success', __('perfil.updated'));
        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el perfil: ' . $e->getMessage()]);
        }
    }
}


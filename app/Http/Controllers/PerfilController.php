<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePerfilRequest;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

            $fotoFile = $request->file('foto');
            if ($fotoFile !== null) {
                if ($user->foto) {
                    $rutaAnterior = str_replace('storage/', '', $user->foto);
                    if (Storage::disk('public')->exists($rutaAnterior)) {
                        Storage::disk('public')->delete($rutaAnterior);
                    }
                }

                $extension = $fotoFile->extension() ?: 'jpg';
                $nombreFoto = Str::uuid() . '.' . $extension;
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
            Log::error('Error al actualizar perfil', ['user_id' => Auth::id(), 'error' => $e->getMessage()]);

            return back()
                ->withInput()
                ->withErrors(['error' => 'Ocurrió un error al actualizar el perfil.']);
        }
    }
}


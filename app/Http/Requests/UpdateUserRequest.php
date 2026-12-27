<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        $actor = $this->user();
        if (!$actor) {
            return false;
        }

        if ($actor->isAdministrador()) {
            return true;
        }

        $objetivo = $this->route('usuario');
        if ($objetivo && $objetivo->isAdministrador()) {
            return false;
        }

        $roleId = $this->input('role_id');
        if ($roleId) {
            $rol = \Spatie\Permission\Models\Role::find($roleId);
            if ($rol) {
                if (strtolower($rol->name) === 'administrador') {
                    return false;
                }
                $permisosActor = $actor->getAllPermissions()->pluck('id');
                if ($rol->permissions()->pluck('id')->diff($permisosActor)->isNotEmpty()) {
                    return false;
                }
            }
        }

        return true;
    }

    
    public function rules(): array
    {
        $userId = $this->route('usuario')->id ?? null;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/u',
            ],
            'email' => [
                'required',
                'email:rfc,dns',
                Rule::unique('users', 'email')->ignore($userId),
                'max:255',
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            ],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif',
                'max:2048',
                'dimensions:max_width=2000,max_height=2000',
            ],
            'role_id' => [
                'required',
                'exists:roles,id',
            ],
            'activo' => [
                'boolean',
            ],
        ];
    }

    
    public function messages(): array
    {
        return [
            'name.regex' => 'El nombre solo puede contener letras y espacios.',
            'email.email' => 'El email debe ser una dirección de correo válida.',
            'password.regex' => 'La contraseña debe contener al menos una mayúscula, una minúscula y un número.',
            'foto.dimensions' => 'La imagen no debe exceder 2000x2000 píxeles.',
        ];
    }
}


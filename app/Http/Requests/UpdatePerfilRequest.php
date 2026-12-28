<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdatePerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El usuario siempre puede editar su propio perfil
    }

    public function rules(): array
    {
        $userId = Auth::id();

        $rules = [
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
            'foto' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif',
                'max:2048',
                'dimensions:max_width=2000,max_height=2000',
            ],
        ];

        $cambiaEmail = Auth::user() && $this->filled('email') && strtolower((string) $this->input('email')) !== strtolower((string) Auth::user()->email);
        $cambiaPassword = $this->filled('password');

        if ($cambiaEmail || $cambiaPassword) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        // Solo validar contraseña si se proporciona
        if ($cambiaPassword) {
            $rules['password'] = [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.regex' => __('validation.name_letters_spaces'),
            'email.email' => __('validation.email_valid_address'),
            'current_password.required' => __('validation.current_password_required'),
            'current_password.current_password' => __('validation.current_password_incorrect'),
            'password.regex' => __('validation.password_complexity'),
            'foto.dimensions' => __('validation.image_max_dimensions'),
        ];
    }
}

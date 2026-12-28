<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'unique' => 'El :attribute ya está en uso.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'image' => 'El campo :attribute debe ser una imagen válida.',
    'mimes' => 'El archivo :attribute debe ser de tipo: :values.',
    'mimetypes' => 'El archivo :attribute debe ser de tipo: :values.',
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'file' => 'El archivo :attribute debe tener al menos :min kilobytes.',
    ],
    'max' => [
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'file' => 'El archivo :attribute no puede ser mayor que :max kilobytes.',
    ],
    'attributes' => [
        'nombre' => 'nombre',
        'descripcion' => 'descripción',
        'precio' => 'precio',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'logo_archivo' => 'logo',
    ],
    'current_password_incorrect' => 'La contraseña actual no es correcta.',
    'current_password_required' => 'Debes ingresar tu contraseña actual para cambiar el correo o la contraseña.',
    'email_valid_address' => 'El email debe ser una dirección de correo válida.',
    'image_max_dimensions' => 'La imagen no debe exceder 2000x2000 píxeles.',
    'name_letters_spaces' => 'El nombre solo puede contener letras y espacios.',
    'password_complexity' => 'La contraseña debe contener al menos una mayúscula, una minúscula y un número.',
];

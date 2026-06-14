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
];

<?php

return [
    'required' => 'The :attribute field is required.',
    'unique' => 'The :attribute has already been taken.',
    'numeric' => 'The :attribute must be a number.',
    'email' => 'The :attribute must be a valid email address.',
    'min' => [
        'string' => 'The :attribute must be at least :min characters.',
        'numeric' => 'The :attribute must be at least :min.',
        'file' => 'The :attribute file must be at least :min kilobytes.',
    ],
    'max' => [
        'string' => 'The :attribute may not be greater than :max characters.',
        'numeric' => 'The :attribute may not be greater than :max.',
        'file' => 'The :attribute file may not be greater than :max kilobytes.',
    ],
    'attributes' => [
        'nombre' => 'name',
        'descripcion' => 'description',
        'precio' => 'price',
        'email' => 'email',
        'password' => 'password',
        'logo_archivo' => 'logo',
    ],
    'current_password_incorrect' => 'The current password is incorrect.',
    'current_password_required' => 'You must enter your current password to change your email or password.',
    'email_valid_address' => 'The email must be a valid email address.',
    'image' => 'The :attribute field must be a valid image.',
    'image_max_dimensions' => 'The image must not exceed 2000x2000 pixels.',
    'mimes' => 'The :attribute file must be of type: :values.',
    'mimetypes' => 'The :attribute file must be of type: :values.',
    'name_letters_spaces' => 'The name may only contain letters and spaces.',
    'password_complexity' => 'The password must contain at least one uppercase letter, one lowercase letter, and one number.',
];

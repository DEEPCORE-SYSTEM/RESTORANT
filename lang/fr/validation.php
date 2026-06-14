<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'unique' => 'Le :attribute a déjà été pris.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'numeric' => 'Le champ :attribute doit être au moins :min.',
    ],
    'max' => [
        'string' => 'Le champ :attribute ne peut pas contenir plus de :max caractères.',
        'numeric' => 'Le champ :attribute ne peut pas être supérieur à :max.',
    ],
    'attributes' => [
        'nombre' => 'nom',
        'descripcion' => 'description',
        'precio' => 'prix',
        'email' => 'email',
        'password' => 'mot de passe',
    ],
];


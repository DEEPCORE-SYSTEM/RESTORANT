<?php

return [
    'required' => 'O campo :attribute é obrigatório.',
    'unique' => 'O :attribute já está em uso.',
    'numeric' => 'O campo :attribute deve ser um número.',
    'email' => 'O campo :attribute deve ser um endereço de e-mail válido.',
    'min' => [
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
        'numeric' => 'O campo :attribute deve ser pelo menos :min.',
    ],
    'max' => [
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
    ],
    'attributes' => [
        'nombre' => 'nome',
        'descripcion' => 'descrição',
        'precio' => 'preço',
        'email' => 'e-mail',
        'password' => 'senha',
    ],
];


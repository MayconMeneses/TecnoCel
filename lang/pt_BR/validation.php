<?php

return [
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute deve ser um texto.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'min' => ['string' => 'O campo :attribute deve ter pelo menos :min caracteres.'],
    'max' => ['string' => 'O campo :attribute deve ter no máximo :max caracteres.'],
    'current_password' => 'A senha atual não confere.',
    'attributes' => [
        'email' => 'e-mail',
        'password' => 'senha',
        'current_password' => 'senha atual',
        'password_confirmation' => 'repetição da senha',
        'code' => 'código',
    ],
];

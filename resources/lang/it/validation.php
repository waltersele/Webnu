<?php

// Validación de los formularios de acceso (registro, login, contraseña).
// Las reglas que no están aquí caen al inglés (fallback_locale).
return [
    'accepted' => 'Devi accettare :attribute.',
    'boolean' => 'Il campo :attribute deve essere vero o falso.',
    'confirmed' => 'La conferma di :attribute non corrisponde.',
    'email' => 'Il campo :attribute deve essere un indirizzo email valido.',
    'required' => 'Il campo :attribute è obbligatorio.',
    'string' => 'Il campo :attribute deve essere un testo.',
    'unique' => ':attribute è già in uso.',
    'max' => [
        'string' => 'Il campo :attribute non può superare :max caratteri.',
        'numeric' => 'Il campo :attribute non può superare :max.',
        'array' => 'Il campo :attribute non può superare :max caratteri.',
        'file' => 'Il campo :attribute non può superare :max caratteri.',
    ],
    'min' => [
        'string' => 'Il campo :attribute deve avere almeno :min caratteri.',
        'numeric' => 'Il campo :attribute deve avere almeno :min.',
        'array' => 'Il campo :attribute deve avere almeno :min caratteri.',
        'file' => 'Il campo :attribute deve avere almeno :min caratteri.',
    ],
    'custom' => [
        'email' => [
            'unique' => 'Questa email è già registrata.',
        ],
    ],
    'attributes' => [
        'name' => 'nome',
        'email' => 'email',
        'password' => 'password',
        'business_name' => 'nome dell’attività',
        'company_name' => 'nome del menu',
        'company_slug' => 'URL del menu',
        'privacy_policy' => 'l’informativa sulla privacy',
    ],
];

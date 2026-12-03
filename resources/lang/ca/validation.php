<?php

// Validación de los formularios de acceso (registro, login, contraseña).
// Las reglas que no están aquí caen al inglés (fallback_locale).
return [
    'accepted' => 'Has d’acceptar :attribute.',
    'boolean' => 'El camp :attribute ha de ser cert o fals.',
    'confirmed' => 'La confirmació de :attribute no coincideix.',
    'email' => 'El camp :attribute ha de ser un correu electrònic vàlid.',
    'required' => 'El camp :attribute és obligatori.',
    'string' => 'El camp :attribute ha de ser un text.',
    'unique' => ':attribute ja està en ús.',
    'max' => [
        'string' => 'El camp :attribute no pot superar :max caràcters.',
        'numeric' => 'El camp :attribute no pot superar :max.',
        'array' => 'El camp :attribute no pot superar :max caràcters.',
        'file' => 'El camp :attribute no pot superar :max caràcters.',
    ],
    'min' => [
        'string' => 'El camp :attribute ha de tenir com a mínim :min caràcters.',
        'numeric' => 'El camp :attribute ha de tenir com a mínim :min.',
        'array' => 'El camp :attribute ha de tenir com a mínim :min caràcters.',
        'file' => 'El camp :attribute ha de tenir com a mínim :min caràcters.',
    ],
    'custom' => [
        'email' => [
            'unique' => 'Aquest correu electrònic ja està registrat.',
        ],
    ],
    'attributes' => [
        'name' => 'nom',
        'email' => 'correu electrònic',
        'password' => 'contrasenya',
        'business_name' => 'nom del negoci',
        'company_name' => 'nom de la carta',
        'company_slug' => 'URL de la carta',
        'privacy_policy' => 'la política de privadesa',
    ],
];

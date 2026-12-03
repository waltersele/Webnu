<?php

// Validación de los formularios de acceso (registro, login, contraseña).
// Las reglas que no están aquí caen al inglés (fallback_locale).
return [
    'accepted' => 'Vous devez accepter :attribute.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation de :attribute ne correspond pas.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette valeur de :attribute est déjà utilisée.',
    'max' => [
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
        'numeric' => 'Le champ :attribute ne peut pas dépasser :max.',
        'array' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
        'file' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'min' => [
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'numeric' => 'Le champ :attribute doit contenir au moins :min.',
        'array' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'file' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'custom' => [
        'email' => [
            'unique' => 'Cette adresse e-mail est déjà enregistrée.',
        ],
    ],
    'attributes' => [
        'name' => 'nom',
        'email' => 'e-mail',
        'password' => 'mot de passe',
        'business_name' => 'nom de l’entreprise',
        'company_name' => 'nom de la carte',
        'company_slug' => 'URL de la carte',
        'privacy_policy' => 'la politique de confidentialité',
    ],
];

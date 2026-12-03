<?php

// Validación de los formularios de acceso (registro, login, contraseña).
// Las reglas que no están aquí caen al inglés (fallback_locale).
return [
    'accepted' => ':attribute muss akzeptiert werden.',
    'boolean' => ':attribute muss wahr oder falsch sein.',
    'confirmed' => 'Die Bestätigung von :attribute stimmt nicht überein.',
    'email' => ':attribute muss eine gültige E-Mail-Adresse sein.',
    'required' => ':attribute ist ein Pflichtfeld.',
    'string' => ':attribute muss ein Text sein.',
    'unique' => ':attribute ist bereits vergeben.',
    'max' => [
        'string' => ':attribute darf höchstens :max Zeichen lang sein.',
        'numeric' => ':attribute darf höchstens :max sein.',
        'array' => ':attribute darf höchstens :max Zeichen lang sein.',
        'file' => ':attribute darf höchstens :max Zeichen lang sein.',
    ],
    'min' => [
        'string' => ':attribute muss mindestens :min Zeichen lang sein.',
        'numeric' => ':attribute muss mindestens :min sein.',
        'array' => ':attribute muss mindestens :min Zeichen lang sein.',
        'file' => ':attribute muss mindestens :min Zeichen lang sein.',
    ],
    'custom' => [
        'email' => [
            'unique' => 'Diese E-Mail-Adresse ist bereits registriert.',
        ],
    ],
    'attributes' => [
        'name' => 'Name',
        'email' => 'E-Mail',
        'password' => 'Passwort',
        'business_name' => 'Name des Betriebs',
        'company_name' => 'Name der Karte',
        'company_slug' => 'URL der Karte',
        'privacy_policy' => 'Datenschutzerklärung',
    ],
];

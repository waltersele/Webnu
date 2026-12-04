<?php

/*
| Titular del servicio (art. 10 LSSI y art. 13 RGPD). Se muestra en la política de privacidad y en los
| términos. Se puede sobrescribir por entorno.
*/
return [
    'owner' => env('LEGAL_OWNER', 'Walter Pérez González'),
    'tax_id' => env('LEGAL_TAX_ID', '48564088W'),
    'address' => env('LEGAL_ADDRESS', 'Calle El Cisne 17, 03690 San Vicente del Raspeig (Alicante), España'),
    'email' => env('LEGAL_EMAIL', 'hello@webnu.es'),
];

<?php

/*
 * Precios de Gemini para estimar el gasto (USD). Se pueden cambiar en Ajustes → «Gasto de IA».
 * Fuente (dic. 2026): Gemini 2.5 Flash-Lite, 0,10 $ / 1M tokens de entrada y 0,40 $ / 1M de
 * salida; búsqueda en Google (grounding) de los modelos 2.5: 1.500 peticiones/día gratis en el
 * plan de pago y luego 35 $ / 1.000. Comprobar en https://ai.google.dev/gemini-api/docs/pricing.
 */
return [
    'input_per_million' => 0.10,
    'output_per_million' => 0.40,
    'grounded_per_request' => 0.035,
    'grounded_free_per_day' => 1500,

    // Tipo de cambio aproximado para comparar el gasto (USD) con lo facturado (EUR). Actualizable en Ajustes.
    'usd_to_eur' => 0.90,

    // Tope diario de gasto de las herramientas públicas («Tu carta en 1 minuto»).
    'public_daily_budget_usd' => 3.0,
];

<?php

/*
 * DEF-005 (v1.1.0): la API HL7 FHIR ya no responde Access-Control-Allow-Origin: *.
 * Solo se admiten los orígenes declarados en CORS_ALLOWED_ORIGINS (separados por comas);
 * por defecto, el propio dominio de la aplicación (APP_URL).
 */
$origenes = array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost'))))));

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
    'allowed_origins' => $origenes,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];

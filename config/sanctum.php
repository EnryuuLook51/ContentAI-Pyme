<?php

return [

    // La API solo acepta tokens «Bearer»; no reutiliza la sesión del navegador.
    'stateful' => [],
    'guard' => [],

    // Minutos de validez de cada token (7 días por defecto).
    'expiration' => (int) env('API_TOKEN_MINUTES', 10080),

    'token_prefix' => '',

];

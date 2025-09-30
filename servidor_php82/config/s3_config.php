<?php

return [
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    'key' => 'TU_ACCESS_KEY_ID',
    'secret' => 'TU_SECRET_ACCESS_KEY',
    
    // Configuración para URLs prefirmadas
    'presigned' => [
        'upload_expiration' => 60, // minutos
        'download_expiration' => 120, // minutos
    ],
    
    // Configuración para el servidor viejo
    'legacy_server' => [
        'endpoint' => 'https://tu-bucket-s3.s3.us-east-1.amazonaws.com',
        'api_key' => 'tu-api-key-para-autenticacion', // Para validar requests del servidor viejo
    ],
];
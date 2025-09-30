<?php

return [
    // Credenciales S3 (solo para verificación, no se usan directamente)
    'access_key' => 'TU_ACCESS_KEY_ID',
    'secret_key' => 'TU_SECRET_ACCESS_KEY',
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    
    // Endpoint del servidor PHP 8.2
    'endpoint' => 'https://tu-servidor-php82.com',
    
    // API key para autenticación con el servidor PHP 8.2
    'api_key' => 'tu-api-key-para-autenticacion',
    
    // Configuración de timeouts
    'timeout' => 300, // segundos
    'upload_timeout' => 600, // segundos para subidas grandes
];
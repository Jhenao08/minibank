<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/s3_config.php';

use App\S3Manager;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener datos del request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos JSON inválidos']);
    exit;
}

// Validar parámetros requeridos
$required = ['action', 'key', 'api_key'];
foreach ($required as $param) {
    if (!isset($input[$param])) {
        http_response_code(400);
        echo json_encode(['error' => "Parámetro requerido: {$param}"]);
        exit;
    }
}

// Validar API key (para seguridad)
if ($input['api_key'] !== $s3Config['legacy_server']['api_key']) {
    http_response_code(401);
    echo json_encode(['error' => 'API key inválida']);
    exit;
}

try {
    $s3Manager = new S3Manager($s3Config);
    
    switch ($input['action']) {
        case 'upload':
            $expiration = $input['expiration'] ?? $s3Config['presigned']['upload_expiration'];
            $result = $s3Manager->generatePresignedUploadUrl($input['key'], $expiration);
            break;
            
        case 'download':
            $expiration = $input['expiration'] ?? $s3Config['presigned']['download_expiration'];
            $result = $s3Manager->generatePresignedDownloadUrl($input['key'], $expiration);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Acción no válida. Use: upload o download']);
            exit;
    }
    
    if ($result['success']) {
        echo json_encode($result);
    } else {
        http_response_code(500);
        echo json_encode($result);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno: ' . $e->getMessage()
    ]);
}
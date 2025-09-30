<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/s3_config.php';

use App\S3Manager;

// Crear instancia del S3Manager
$s3Manager = new S3Manager($s3Config);

echo "=== Ejemplo de uso S3Manager (PHP 8.2) ===\n\n";

// 1. Subir archivo
echo "1. Subiendo archivo...\n";
$uploadResult = $s3Manager->uploadFile(
    '/ruta/local/archivo.txt',
    'uploads/archivo_' . time() . '.txt',
    ['description' => 'Archivo de prueba']
);

if ($uploadResult['success']) {
    echo "✅ Archivo subido: " . $uploadResult['url'] . "\n";
} else {
    echo "❌ Error: " . $uploadResult['error'] . "\n";
}

// 2. Listar archivos
echo "\n2. Listando archivos...\n";
$listResult = $s3Manager->listFiles('uploads/');

if ($listResult['success']) {
    echo "📁 Archivos encontrados:\n";
    foreach ($listResult['files'] as $file) {
        echo "  - {$file['key']} ({$file['size']} bytes)\n";
    }
} else {
    echo "❌ Error: " . $listResult['error'] . "\n";
}

// 3. Generar URL prefirmada para subida (para servidor viejo)
echo "\n3. Generando URL prefirmada para subida...\n";
$presignedUpload = $s3Manager->generatePresignedUploadUrl('legacy/archivo_viejo.txt', 30);

if ($presignedUpload['success']) {
    echo "🔗 URL prefirmada (subida): " . $presignedUpload['url'] . "\n";
    echo "⏰ Expira en: " . date('Y-m-d H:i:s', $presignedUpload['expires']) . "\n";
} else {
    echo "❌ Error: " . $presignedUpload['error'] . "\n";
}

// 4. Generar URL prefirmada para descarga (para servidor viejo)
echo "\n4. Generando URL prefirmada para descarga...\n";
$presignedDownload = $s3Manager->generatePresignedDownloadUrl('uploads/archivo.txt', 60);

if ($presignedDownload['success']) {
    echo "🔗 URL prefirmada (descarga): " . $presignedDownload['url'] . "\n";
    echo "⏰ Expira en: " . date('Y-m-d H:i:s', $presignedDownload['expires']) . "\n";
} else {
    echo "❌ Error: " . $presignedDownload['error'] . "\n";
}

echo "\n=== Fin del ejemplo ===\n";
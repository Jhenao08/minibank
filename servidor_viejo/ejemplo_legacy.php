<?php

require_once 's3_legacy.php';
require_once 'config_legacy.php';

// Crear instancia del cliente legacy
$s3Client = new S3LegacyClient($config);

echo "=== Ejemplo de uso S3LegacyClient (Servidor Viejo) ===\n\n";

// 1. Subir archivo
echo "1. Subiendo archivo...\n";
$uploadResult = $s3Client->uploadFile(
    '/ruta/local/archivo_viejo.txt',
    'legacy/archivo_' . time() . '.txt',
    60 // 60 minutos de expiración
);

if ($uploadResult['success']) {
    echo "✅ Archivo subido: " . $uploadResult['url'] . "\n";
    $s3Key = $uploadResult['key'];
} else {
    echo "❌ Error: " . $uploadResult['error'] . "\n";
    exit;
}

// 2. Verificar si el archivo existe
echo "\n2. Verificando existencia del archivo...\n";
if ($s3Client->fileExists($s3Key)) {
    echo "✅ El archivo existe en S3\n";
} else {
    echo "❌ El archivo no existe en S3\n";
}

// 3. Obtener información del archivo
echo "\n3. Obteniendo información del archivo...\n";
$fileInfo = $s3Client->getFileInfo($s3Key);

if ($fileInfo['success']) {
    echo "📁 Información del archivo:\n";
    echo "  - Clave: " . $fileInfo['key'] . "\n";
    echo "  - Tamaño: " . $fileInfo['size'] . " bytes\n";
    echo "  - Tipo: " . $fileInfo['contentType'] . "\n";
    echo "  - Modificado: " . $fileInfo['lastModified'] . "\n";
} else {
    echo "❌ Error: " . $fileInfo['error'] . "\n";
}

// 4. Descargar archivo
echo "\n4. Descargando archivo...\n";
$downloadResult = $s3Client->downloadFile(
    $s3Key,
    '/tmp/archivo_descargado_' . time() . '.txt',
    120 // 120 minutos de expiración
);

if ($downloadResult['success']) {
    echo "✅ Archivo descargado: " . $downloadResult['localPath'] . "\n";
    echo "📊 Tamaño descargado: " . $downloadResult['size'] . " bytes\n";
} else {
    echo "❌ Error: " . $downloadResult['error'] . "\n";
}

echo "\n=== Fin del ejemplo ===\n";
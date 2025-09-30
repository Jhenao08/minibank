#!/bin/bash

# 🚀 Script de Instalación Rápida - Migración S3
# Para servidores PHP 8.2 y Legacy

echo "=== 🚀 Instalación Rápida - Migración S3 ==="
echo ""

# Verificar PHP
echo "📋 Verificando versión de PHP..."
php_version=$(php -v | head -n 1 | cut -d ' ' -f 2 | cut -d '.' -f 1,2)
echo "Versión de PHP detectada: $php_version"

if (( $(echo "$php_version >= 8.2" | bc -l) )); then
    echo "✅ PHP 8.2+ detectado - Configurando servidor moderno"
    SERVER_TYPE="modern"
else
    echo "⚠️  PHP $php_version detectado - Configurando servidor legacy"
    SERVER_TYPE="legacy"
fi

echo ""

# Crear directorios
echo "📁 Creando estructura de directorios..."
mkdir -p servidor_php82/{src,config,api}
mkdir -p servidor_viejo
echo "✅ Directorios creados"

# Configurar servidor moderno si es PHP 8.2+
if [ "$SERVER_TYPE" = "modern" ]; then
    echo ""
    echo "🔧 Configurando servidor PHP 8.2..."
    
    # Instalar Composer si no existe
    if ! command -v composer &> /dev/null; then
        echo "📦 Instalando Composer..."
        curl -sS https://getcomposer.org/installer | php
        mv composer.phar /usr/local/bin/composer
        chmod +x /usr/local/bin/composer
    fi
    
    # Instalar dependencias
    echo "📦 Instalando dependencias AWS SDK..."
    cd servidor_php82
    composer install --no-dev --optimize-autoloader
    cd ..
    
    echo "✅ Servidor PHP 8.2 configurado"
fi

# Configurar servidor legacy
echo ""
echo "🔧 Configurando servidor legacy..."

# Copiar archivos legacy
cp s3_legacy.php servidor_viejo/
cp s3_direct.php servidor_viejo/
cp config_legacy.php servidor_viejo/
cp ejemplo_legacy.php servidor_viejo/

echo "✅ Servidor legacy configurado"

# Crear archivo de configuración de ejemplo
echo ""
echo "⚙️  Creando archivos de configuración..."

cat > config_ejemplo.php << 'EOF'
<?php
// 🔐 CONFIGURACIÓN REQUERIDA - Editar antes de usar

// Servidor PHP 8.2
$config_php82 = [
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    'key' => 'TU_ACCESS_KEY_ID',
    'secret' => 'TU_SECRET_ACCESS_KEY',
    'legacy_server' => [
        'endpoint' => 'https://tu-servidor-php82.com',
        'api_key' => 'tu-api-key-segura-' . uniqid(),
    ],
];

// Servidor Legacy
$config_legacy = [
    'access_key' => 'TU_ACCESS_KEY_ID',
    'secret_key' => 'TU_SECRET_ACCESS_KEY',
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    'endpoint' => 'https://tu-servidor-php82.com',
    'api_key' => 'tu-api-key-segura-' . uniqid(),
];

echo "📝 Archivo de configuración creado: config_ejemplo.php";
echo "⚠️  IMPORTANTE: Editar las credenciales antes de usar";
EOF

echo "✅ Archivo de configuración creado"

# Crear script de prueba
cat > probar_instalacion.php << 'EOF'
<?php
// 🧪 Script de Prueba - Migración S3

echo "=== 🧪 Prueba de Instalación S3 ===\n\n";

// Verificar PHP
$php_version = phpversion();
echo "📋 Versión de PHP: $php_version\n";

// Verificar extensiones
$required_extensions = ['curl', 'json', 'openssl'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (empty($missing_extensions)) {
    echo "✅ Extensiones requeridas: OK\n";
} else {
    echo "❌ Extensiones faltantes: " . implode(', ', $missing_extensions) . "\n";
}

// Verificar archivos
$files_to_check = [
    'servidor_php82/composer.json',
    'servidor_php82/src/S3Manager.php',
    'servidor_viejo/s3_legacy.php',
    'servidor_viejo/s3_direct.php',
];

echo "\n📁 Verificando archivos:\n";
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file\n";
    } else {
        echo "❌ $file (faltante)\n";
    }
}

// Verificar Composer (si es PHP 8.2+)
if (version_compare($php_version, '8.2.0', '>=')) {
    if (file_exists('servidor_php82/vendor/autoload.php')) {
        echo "✅ Composer autoload: OK\n";
    } else {
        echo "❌ Composer autoload: Faltante (ejecutar: composer install)\n";
    }
}

echo "\n=== Fin de la Prueba ===\n";
EOF

echo "✅ Script de prueba creado"

# Hacer ejecutables
chmod +x probar_instalacion.php

echo ""
echo "🎉 ¡Instalación completada!"
echo ""
echo "📋 Próximos pasos:"
echo "1. Editar config_ejemplo.php con tus credenciales AWS"
echo "2. Ejecutar: php probar_instalacion.php"
echo "3. Revisar README_MIGRACION_S3.md para uso detallado"
echo ""
echo "🔗 Archivos importantes:"
echo "   - README_MIGRACION_S3.md (documentación completa)"
echo "   - config_ejemplo.php (configuración)"
echo "   - probar_instalacion.php (pruebas)"
echo ""
echo "¡Listo para migrar! 🚀"
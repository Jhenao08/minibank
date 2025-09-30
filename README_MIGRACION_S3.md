# 🚀 Guía de Migración S3 - PHP 8.2 + Servidor Legacy

## 📋 Resumen de la Estrategia

Esta implementación permite una migración gradual de S3 usando dos enfoques:

- **Servidor Nuevo (PHP 8.2)**: AWS SDK completo con todas las funcionalidades
- **Servidor Viejo**: Conexión directa usando URLs prefirmadas o firma AWS v4

## 🏗️ Arquitectura

```
┌─────────────────────┐    ┌─────────────────────┐    ┌─────────────────────┐
│   Servidor Viejo    │    │  Servidor PHP 8.2   │    │      AWS S3         │
│   (PHP 5.6+)       │    │   (AWS SDK v3)      │    │                     │
│                     │    │                     │    │                     │
│ ┌─────────────────┐ │    │ ┌─────────────────┐ │    │ ┌─────────────────┐ │
│ │ S3LegacyClient  │ │───▶│ │   S3Manager     │ │───▶│ │   Bucket S3     │ │
│ │ (URLs prefirm.) │ │    │ │ (SDK completo)  │ │    │ │                 │ │
│ └─────────────────┘ │    │ └─────────────────┘ │    │ └─────────────────┘ │
│                     │    │                     │    │                     │
│ ┌─────────────────┐ │    │ ┌─────────────────┐ │    │                     │
│ │ S3DirectClient  │ │───▶│ │ API Presigned   │ │    │                     │
│ │ (Firma AWS v4)  │ │    │ │ URLs Endpoint   │ │    │                     │
│ └─────────────────┘ │    │ └─────────────────┘ │    │                     │
└─────────────────────┘    └─────────────────────┘    └─────────────────────┘
```

## 🔧 Instalación

### Servidor PHP 8.2

1. **Instalar dependencias:**
```bash
cd servidor_php82
composer install
```

2. **Configurar credenciales:**
```php
// config/s3_config.php
return [
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    'key' => 'TU_ACCESS_KEY_ID',
    'secret' => 'TU_SECRET_ACCESS_KEY',
    'legacy_server' => [
        'endpoint' => 'https://tu-servidor-php82.com',
        'api_key' => 'tu-api-key-segura',
    ],
];
```

3. **Configurar servidor web:**
```apache
# .htaccess para Apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/$1 [L]
```

### Servidor Viejo

1. **Copiar archivos:**
```bash
# Copiar a tu servidor viejo
s3_legacy.php
s3_direct.php
config_legacy.php
```

2. **Configurar credenciales:**
```php
// config_legacy.php
return [
    'access_key' => 'TU_ACCESS_KEY_ID',
    'secret_key' => 'TU_SECRET_ACCESS_KEY',
    'bucket' => 'tu-bucket-s3',
    'region' => 'us-east-1',
    'endpoint' => 'https://tu-servidor-php82.com',
    'api_key' => 'tu-api-key-segura',
];
```

## 📖 Uso

### Servidor PHP 8.2 (Completo)

```php
<?php
require_once 'vendor/autoload.php';
require_once 'config/s3_config.php';

use App\S3Manager;

$s3Manager = new S3Manager($s3Config);

// Subir archivo
$result = $s3Manager->uploadFile(
    '/ruta/local/archivo.txt',
    'uploads/archivo.txt'
);

// Generar URL prefirmada para servidor viejo
$presigned = $s3Manager->generatePresignedUploadUrl(
    'legacy/archivo.txt',
    60 // 60 minutos
);
```

### Servidor Viejo (URLs Prefirmadas - Recomendado)

```php
<?php
require_once 's3_legacy.php';
require_once 'config_legacy.php';

$s3Client = new S3LegacyClient($config);

// Subir archivo
$result = $s3Client->uploadFile(
    '/ruta/local/archivo.txt',
    'legacy/archivo.txt',
    60 // 60 minutos de expiración
);

// Descargar archivo
$result = $s3Client->downloadFile(
    'uploads/archivo.txt',
    '/ruta/local/descarga.txt',
    120 // 120 minutos de expiración
);
```

### Servidor Viejo (Conexión Directa)

```php
<?php
require_once 's3_direct.php';
require_once 'config_legacy.php';

$s3Client = new S3DirectClient($config);

// Subir archivo (firma AWS v4)
$result = $s3Client->uploadFile(
    '/ruta/local/archivo.txt',
    'direct/archivo.txt'
);

// Descargar archivo
$result = $s3Client->downloadFile(
    'uploads/archivo.txt',
    '/ruta/local/descarga.txt'
);
```

## 🔐 Seguridad

### URLs Prefirmadas (Recomendado)
- ✅ Más seguro
- ✅ No expone credenciales
- ✅ Control de expiración
- ✅ Fácil de implementar

### Conexión Directa
- ⚠️ Expone credenciales en el código
- ⚠️ Requiere firma AWS v4 manual
- ⚠️ Más complejo de mantener

## 📊 Comparación de Métodos

| Característica | PHP 8.2 + SDK | Legacy + Presigned | Legacy + Direct |
|----------------|---------------|-------------------|-----------------|
| **Complejidad** | Baja | Media | Alta |
| **Seguridad** | Alta | Alta | Media |
| **Mantenimiento** | Fácil | Fácil | Difícil |
| **Funcionalidades** | Completa | Limitada | Limitada |
| **Dependencias** | Composer | Ninguna | Ninguna |

## 🚀 Migración Gradual

### Fase 1: Configuración Inicial
1. Instalar servidor PHP 8.2 con AWS SDK
2. Configurar API de URLs prefirmadas
3. Implementar cliente legacy en servidor viejo

### Fase 2: Pruebas
1. Probar subida/descarga con URLs prefirmadas
2. Verificar compatibilidad con código existente
3. Ajustar timeouts y configuraciones

### Fase 3: Migración
1. Migrar funcionalidades críticas primero
2. Mantener ambos sistemas en paralelo
3. Migrar gradualmente el resto

### Fase 4: Limpieza
1. Desactivar servidor viejo
2. Migrar completamente a PHP 8.2
3. Limpiar código legacy

## 🛠️ Troubleshooting

### Error: "API key inválida"
- Verificar que la API key coincida en ambos servidores
- Revisar configuración de `config_legacy.php`

### Error: "URL prefirmada expirada"
- Aumentar tiempo de expiración
- Verificar sincronización de relojes entre servidores

### Error: "No se pudo leer el archivo local"
- Verificar permisos de archivos
- Comprobar que el archivo existe
- Revisar límites de `upload_max_filesize`

### Error: "Error en subida: HTTP 403"
- Verificar credenciales AWS
- Comprobar permisos del bucket
- Revisar política de CORS

## 📞 Soporte

Para problemas específicos:
1. Revisar logs de error de PHP
2. Verificar configuración de AWS
3. Comprobar conectividad de red
4. Validar permisos de archivos

## 🔄 Actualizaciones

### Versión 1.0
- Implementación inicial
- Soporte para PHP 5.6+
- URLs prefirmadas
- Conexión directa S3

### Próximas versiones
- [ ] Soporte para múltiples buckets
- [ ] Caché de URLs prefirmadas
- [ ] Métricas y logging
- [ ] Interfaz web de administración
<?php

namespace App;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use Aws\S3\Exception\S3Exception;

class S3Manager
{
    private S3Client $s3Client;
    private string $bucket;
    private string $region;

    public function __construct(array $config)
    {
        $this->bucket = $config['bucket'];
        $this->region = $config['region'] ?? 'us-east-1';
        
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => $this->region,
            'credentials' => [
                'key' => $config['key'],
                'secret' => $config['secret'],
            ],
        ]);
    }

    /**
     * Subir archivo a S3
     */
    public function uploadFile(string $localPath, string $s3Key, array $metadata = []): array
    {
        try {
            $result = $this->s3Client->putObject([
                'Bucket' => $this->bucket,
                'Key' => $s3Key,
                'SourceFile' => $localPath,
                'Metadata' => $metadata,
                'ACL' => 'private', // Cambiar a 'public-read' si necesitas acceso público
            ]);

            return [
                'success' => true,
                'url' => $result['ObjectURL'],
                'key' => $s3Key,
                'etag' => $result['ETag'],
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Descargar archivo de S3
     */
    public function downloadFile(string $s3Key, string $localPath): array
    {
        try {
            $result = $this->s3Client->getObject([
                'Bucket' => $this->bucket,
                'Key' => $s3Key,
                'SaveAs' => $localPath,
            ]);

            return [
                'success' => true,
                'localPath' => $localPath,
                'contentType' => $result['ContentType'],
                'size' => $result['ContentLength'],
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generar URL prefirmada para subida (servidor viejo)
     */
    public function generatePresignedUploadUrl(string $s3Key, int $expirationMinutes = 60): array
    {
        try {
            $cmd = $this->s3Client->getCommand('PutObject', [
                'Bucket' => $this->bucket,
                'Key' => $s3Key,
            ]);

            $request = $this->s3Client->createPresignedRequest($cmd, "+{$expirationMinutes} minutes");
            $presignedUrl = (string) $request->getUri();

            return [
                'success' => true,
                'url' => $presignedUrl,
                'key' => $s3Key,
                'expires' => time() + ($expirationMinutes * 60),
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generar URL prefirmada para descarga (servidor viejo)
     */
    public function generatePresignedDownloadUrl(string $s3Key, int $expirationMinutes = 60): array
    {
        try {
            $cmd = $this->s3Client->getCommand('GetObject', [
                'Bucket' => $this->bucket,
                'Key' => $s3Key,
            ]);

            $request = $this->s3Client->createPresignedRequest($cmd, "+{$expirationMinutes} minutes");
            $presignedUrl = (string) $request->getUri();

            return [
                'success' => true,
                'url' => $presignedUrl,
                'key' => $s3Key,
                'expires' => time() + ($expirationMinutes * 60),
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Listar archivos en S3
     */
    public function listFiles(string $prefix = ''): array
    {
        try {
            $result = $this->s3Client->listObjectsV2([
                'Bucket' => $this->bucket,
                'Prefix' => $prefix,
            ]);

            $files = [];
            if (isset($result['Contents'])) {
                foreach ($result['Contents'] as $object) {
                    $files[] = [
                        'key' => $object['Key'],
                        'size' => $object['Size'],
                        'lastModified' => $object['LastModified']->format('Y-m-d H:i:s'),
                        'etag' => $object['ETag'],
                    ];
                }
            }

            return [
                'success' => true,
                'files' => $files,
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Eliminar archivo de S3
     */
    public function deleteFile(string $s3Key): array
    {
        try {
            $this->s3Client->deleteObject([
                'Bucket' => $this->bucket,
                'Key' => $s3Key,
            ]);

            return [
                'success' => true,
                'key' => $s3Key,
            ];
        } catch (S3Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
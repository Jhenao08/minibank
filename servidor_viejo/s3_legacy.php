<?php

/**
 * Cliente S3 Legacy para servidores con PHP anterior
 * Compatible con PHP 5.6+ sin dependencias externas
 */
class S3LegacyClient
{
    private $accessKey;
    private $secretKey;
    private $bucket;
    private $region;
    private $endpoint;
    private $apiKey;

    public function __construct($config)
    {
        $this->accessKey = $config['access_key'];
        $this->secretKey = $config['secret_key'];
        $this->bucket = $config['bucket'];
        $this->region = $config['region'];
        $this->endpoint = $config['endpoint'];
        $this->apiKey = $config['api_key'];
    }

    /**
     * Obtener URL prefirmada del servidor PHP 8.2
     */
    private function getPresignedUrl($action, $key, $expiration = null)
    {
        $data = [
            'action' => $action,
            'key' => $key,
            'api_key' => $this->apiKey,
        ];
        
        if ($expiration) {
            $data['expiration'] = $expiration;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->endpoint . '/api/presigned_urls.php');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['success' => false, 'error' => 'Error HTTP: ' . $httpCode];
        }

        $result = json_decode($response, true);
        return $result ?: ['success' => false, 'error' => 'Respuesta inválida'];
    }

    /**
     * Subir archivo usando URL prefirmada
     */
    public function uploadFile($localPath, $s3Key, $expiration = 60)
    {
        // Obtener URL prefirmada
        $presigned = $this->getPresignedUrl('upload', $s3Key, $expiration);
        
        if (!$presigned['success']) {
            return $presigned;
        }

        // Leer archivo local
        if (!file_exists($localPath)) {
            return ['success' => false, 'error' => 'Archivo local no encontrado'];
        }

        $fileContent = file_get_contents($localPath);
        if ($fileContent === false) {
            return ['success' => false, 'error' => 'No se pudo leer el archivo local'];
        }

        // Subir usando URL prefirmada
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $presigned['url']);
        curl_setopt($ch, CURLOPT_PUT, true);
        curl_setopt($ch, CURLOPT_INFILE, fopen($localPath, 'r'));
        curl_setopt($ch, CURLOPT_INFILESIZE, filesize($localPath));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return [
                'success' => true,
                'key' => $s3Key,
                'url' => "https://{$this->bucket}.s3.{$this->region}.amazonaws.com/{$s3Key}",
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error en subida: HTTP ' . $httpCode,
            ];
        }
    }

    /**
     * Descargar archivo usando URL prefirmada
     */
    public function downloadFile($s3Key, $localPath, $expiration = 120)
    {
        // Obtener URL prefirmada
        $presigned = $this->getPresignedUrl('download', $s3Key, $expiration);
        
        if (!$presigned['success']) {
            return $presigned;
        }

        // Descargar archivo
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $presigned['url']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $fileContent = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return [
                'success' => false,
                'error' => 'Error en descarga: HTTP ' . $httpCode,
            ];
        }

        // Guardar archivo local
        $result = file_put_contents($localPath, $fileContent);
        if ($result === false) {
            return [
                'success' => false,
                'error' => 'No se pudo guardar el archivo local',
            ];
        }

        return [
            'success' => true,
            'localPath' => $localPath,
            'size' => strlen($fileContent),
        ];
    }

    /**
     * Verificar si un archivo existe (usando HEAD request)
     */
    public function fileExists($s3Key)
    {
        $url = "https://{$this->bucket}.s3.{$this->region}.amazonaws.com/{$s3Key}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode === 200;
    }

    /**
     * Obtener información de un archivo
     */
    public function getFileInfo($s3Key)
    {
        $url = "https://{$this->bucket}.s3.{$this->region}.amazonaws.com/{$s3Key}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HEADER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return ['success' => false, 'error' => 'Archivo no encontrado'];
        }

        $headers = substr($response, 0, $headerSize);
        $headersArray = [];
        
        foreach (explode("\n", $headers) as $header) {
            if (strpos($header, ':') !== false) {
                list($key, $value) = explode(':', $header, 2);
                $headersArray[trim($key)] = trim($value);
            }
        }

        return [
            'success' => true,
            'key' => $s3Key,
            'size' => isset($headersArray['Content-Length']) ? (int)$headersArray['Content-Length'] : 0,
            'contentType' => isset($headersArray['Content-Type']) ? $headersArray['Content-Type'] : 'unknown',
            'lastModified' => isset($headersArray['Last-Modified']) ? $headersArray['Last-Modified'] : null,
        ];
    }
}
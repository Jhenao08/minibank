<?php

/**
 * Cliente S3 Directo para servidores muy antiguos
 * Usa solo funciones básicas de PHP sin curl
 */
class S3DirectClient
{
    private $accessKey;
    private $secretKey;
    private $bucket;
    private $region;

    public function __construct($config)
    {
        $this->accessKey = $config['access_key'];
        $this->secretKey = $config['secret_key'];
        $this->bucket = $config['bucket'];
        $this->region = $config['region'];
    }

    /**
     * Crear firma AWS v4
     */
    private function createSignature($method, $uri, $queryString, $headers, $payload, $timestamp)
    {
        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = date('Ymd', $timestamp) . '/' . $this->region . '/s3/aws4_request';
        
        $canonicalHeaders = '';
        $signedHeaders = '';
        ksort($headers);
        foreach ($headers as $key => $value) {
            $canonicalHeaders .= strtolower($key) . ':' . $value . "\n";
            $signedHeaders .= strtolower($key) . ';';
        }
        $signedHeaders = rtrim($signedHeaders, ';');

        $canonicalRequest = $method . "\n" .
                           $uri . "\n" .
                           $queryString . "\n" .
                           $canonicalHeaders . "\n" .
                           $signedHeaders . "\n" .
                           hash('sha256', $payload);

        $stringToSign = $algorithm . "\n" .
                       $timestamp . "\n" .
                       $credentialScope . "\n" .
                       hash('sha256', $canonicalRequest);

        $dateKey = hash_hmac('sha256', date('Ymd', $timestamp), 'AWS4' . $this->secretKey, true);
        $dateRegionKey = hash_hmac('sha256', $this->region, $dateKey, true);
        $dateRegionServiceKey = hash_hmac('sha256', 's3', $dateRegionKey, true);
        $signingKey = hash_hmac('sha256', 'aws4_request', $dateRegionServiceKey, true);

        return hash_hmac('sha256', $stringToSign, $signingKey);
    }

    /**
     * Subir archivo directamente a S3
     */
    public function uploadFile($localPath, $s3Key)
    {
        if (!file_exists($localPath)) {
            return ['success' => false, 'error' => 'Archivo local no encontrado'];
        }

        $fileContent = file_get_contents($localPath);
        if ($fileContent === false) {
            return ['success' => false, 'error' => 'No se pudo leer el archivo local'];
        }

        $timestamp = time();
        $date = gmdate('Ymd\THis\Z', $timestamp);
        $uri = '/' . $this->bucket . '/' . $s3Key;
        
        $headers = [
            'Host' => $this->bucket . '.s3.' . $this->region . '.amazonaws.com',
            'X-Amz-Content-Sha256' => hash('sha256', $fileContent),
            'X-Amz-Date' => $date,
            'Content-Type' => 'application/octet-stream',
        ];

        $signature = $this->createSignature('PUT', $uri, '', $headers, $fileContent, $timestamp);
        
        $headers['Authorization'] = 'AWS4-HMAC-SHA256 ' .
                                   'Credential=' . $this->accessKey . '/' . date('Ymd', $timestamp) . '/' . $this->region . '/s3/aws4_request, ' .
                                   'SignedHeaders=host;x-amz-content-sha256;x-amz-date, ' .
                                   'Signature=' . $signature;

        $url = 'https://' . $this->bucket . '.s3.' . $this->region . '.amazonaws.com/' . $s3Key;
        
        $context = stream_context_create([
            'http' => [
                'method' => 'PUT',
                'header' => implode("\r\n", array_map(function($k, $v) { return $k . ': ' . $v; }, array_keys($headers), $headers)),
                'content' => $fileContent,
                'timeout' => 300,
            ]
        ]);

        $result = file_get_contents($url, false, $context);
        
        if ($result !== false) {
            return [
                'success' => true,
                'key' => $s3Key,
                'url' => $url,
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error en la subida del archivo',
            ];
        }
    }

    /**
     * Descargar archivo directamente de S3
     */
    public function downloadFile($s3Key, $localPath)
    {
        $timestamp = time();
        $date = gmdate('Ymd\THis\Z', $timestamp);
        $uri = '/' . $this->bucket . '/' . $s3Key;
        
        $headers = [
            'Host' => $this->bucket . '.s3.' . $this->region . '.amazonaws.com',
            'X-Amz-Date' => $date,
        ];

        $signature = $this->createSignature('GET', $uri, '', $headers, '', $timestamp);
        
        $headers['Authorization'] = 'AWS4-HMAC-SHA256 ' .
                                   'Credential=' . $this->accessKey . '/' . date('Ymd', $timestamp) . '/' . $this->region . '/s3/aws4_request, ' .
                                   'SignedHeaders=host;x-amz-date, ' .
                                   'Signature=' . $signature;

        $url = 'https://' . $this->bucket . '.s3.' . $this->region . '.amazonaws.com/' . $s3Key;
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", array_map(function($k, $v) { return $k . ': ' . $v; }, array_keys($headers), $headers)),
                'timeout' => 300,
            ]
        ]);

        $fileContent = file_get_contents($url, false, $context);
        
        if ($fileContent !== false) {
            $result = file_put_contents($localPath, $fileContent);
            if ($result !== false) {
                return [
                    'success' => true,
                    'localPath' => $localPath,
                    'size' => strlen($fileContent),
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'No se pudo guardar el archivo local',
                ];
            }
        } else {
            return [
                'success' => false,
                'error' => 'Error en la descarga del archivo',
            ];
        }
    }
}
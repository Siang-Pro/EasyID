<?php

define('TMP_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'tmp');
define('SESSION_EXPIRY', 3600);

function getBaseUrl() {
    $protocol = 'http';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $protocol = 'https';
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        $protocol = 'https';
    } elseif (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
        $protocol = 'https';
    }

    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'];

    if (($pos = strpos($script, '/api/')) !== false) {
        $basePath = substr($script, 0, $pos);
    } else {
        $basePath = rtrim(dirname($script), '/\\');
    }

    return rtrim($protocol . '://' . $host . $basePath, '/');
}

function ensureTmpDir() {
    if (!is_dir(TMP_DIR)) {
        mkdir(TMP_DIR, 0755, true);
    }
}

function cleanExpiredSessions() {
    if (!is_dir(TMP_DIR)) return;
    $files = glob(TMP_DIR . DIRECTORY_SEPARATOR . '*.json');
    if (!$files) return;
    $now = time();
    foreach ($files as $file) {
        if ($now - filemtime($file) > SESSION_EXPIRY) {
            @unlink($file);
        }
    }
}

function generateUUID() {
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return sprintf(
        '%s-%s-%s-%s-%s',
        bin2hex(substr($bytes, 0, 4)),
        bin2hex(substr($bytes, 4, 2)),
        bin2hex(substr($bytes, 6, 2)),
        bin2hex(substr($bytes, 8, 2)),
        bin2hex(substr($bytes, 10, 6))
    );
}

function isValidUUID($str) {
    return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $str);
}

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function curlGet($url, $headers = []) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);
    } else {
        $headerStr = $headers ? implode("\r\n", $headers) : '';
        $opts = [
            'http' => [
                'method'        => 'GET',
                'header'        => $headerStr,
                'timeout'       => 10,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true],
        ];
        $context  = stream_context_create($opts);
        $response = @file_get_contents($url, false, $context);
        $httpCode = 0;
        $error    = '';
        if ($response === false) {
            $error = 'Request failed';
        } elseif (isset($http_response_header[0])) {
            preg_match('/\d{3}/', $http_response_header[0], $m);
            $httpCode = (int) ($m[0] ?? 0);
        }
    }

    if ($error) {
        return ['error' => $error, 'http_code' => 0, 'body' => null];
    }

    return [
        'body'      => json_decode($response, true),
        'http_code' => $httpCode,
    ];
}

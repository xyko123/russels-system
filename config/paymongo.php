<?php
/**
 * PayMongo Checkout Sessions v1 & Webhook Signature Helpers
 * Russel's Glass, Wood and Metals
 */

declare(strict_types=1);

/**
 * Load key=value pairs from project .env file if present.
 */
function loadEnvFile(string $envPath): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $vars = [];
    if (is_file($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                    continue;
                }
                $eqPos = strpos($trimmed, '=');
                if ($eqPos === false) {
                    continue;
                }
                $key = trim(substr($trimmed, 0, $eqPos));
                $val = trim(substr($trimmed, $eqPos + 1));
                $val = trim($val, "\"'");
                $vars[$key] = $val;
            }
        }
    }
    $cache = $vars;
    return $vars;
}

function getEnvVar(string $key, string $default = ''): string {
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        return $env;
    }
    $fileVars = loadEnvFile(__DIR__ . '/../.env');
    return $fileVars[$key] ?? $default;
}

function paymongoConfig(): array {
    $defaultAppUrl = defined('BASE_URL') && BASE_URL !== ''
        ? BASE_URL
        : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https://' : 'http://')
          . ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return [
        'secret_key'     => getEnvVar('PAYMONGO_SECRET_KEY'),
        'public_key'     => getEnvVar('PAYMONGO_PUBLIC_KEY'),
        'webhook_secret' => getEnvVar('PAYMONGO_WEBHOOK_SECRET'),
        'app_public_url' => rtrim(getEnvVar('APP_PUBLIC_URL', $defaultAppUrl), '/'),
    ];
}

/**
 * Execute a PayMongo v1 REST API call using Basic Auth.
 */
function paymongoApiRequest(string $method, string $path, array $payload = []): array {
    $cfg = paymongoConfig();
    if (empty($cfg['secret_key'])) {
        throw new RuntimeException('PAYMONGO_SECRET_KEY is not configured in .env.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is required for PayMongo API requests.');
    }

    $url = 'https://api.paymongo.com/v1/' . ltrim($path, '/');
    $ch = curl_init($url);

    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($cfg['secret_key'] . ':'),
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
    ]);

    if (!empty($payload)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
    }

    $rawResponse = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($rawResponse === false) {
        throw new RuntimeException('PayMongo network error: ' . $curlErr);
    }

    $decoded = json_decode($rawResponse, true);
    if (!is_array($decoded)) {
        throw new RuntimeException("Invalid JSON response from PayMongo (HTTP {$httpCode}).");
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $errDetail = $decoded['errors'][0]['detail'] ?? "HTTP {$httpCode}";
        throw new RuntimeException('PayMongo API error: ' . $errDetail);
    }

    return $decoded;
}

/**
 * Verify PayMongo-Signature header (`t=<ts>,te=<test_sig>,li=<live_sig>`).
 */
function verifyPaymongoSignature(string $rawBody, string $sigHeader, string $webhookSecret, int $toleranceSeconds = 300): bool {
    if ($sigHeader === '' || $webhookSecret === '') {
        return false;
    }

    $parts = [];
    foreach (explode(',', $sigHeader) as $segment) {
        $kv = explode('=', trim($segment), 2);
        if (count($kv) === 2) {
            $parts[$kv[0]] = $kv[1];
        }
    }

    $timestamp = $parts['t'] ?? '';
    $testSig   = $parts['te'] ?? '';
    $liveSig   = $parts['li'] ?? '';

    if ($timestamp === '' || ($testSig === '' && $liveSig === '')) {
        return false;
    }
    if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $toleranceSeconds) {
        return false;
    }

    $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $webhookSecret);

    if ($liveSig !== '' && hash_equals($expected, $liveSig)) {
        return true;
    }
    if ($testSig !== '' && hash_equals($expected, $testSig)) {
        return true;
    }

    return false;
}

/**
 * Map PayMongo / API method slug to database ENUM label.
 */
function mapPaymentMethodLabel(string $method): string {
    $map = [
        'qrph'          => 'QR Ph',
        'gcash'         => 'GCash',
        'paymaya'       => 'PayMaya',
        'card'          => 'Card',
        'dob'           => 'DOB',
        'cash'          => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'check'         => 'Check',
    ];
    $key = strtolower(trim($method));
    return $map[$key] ?? 'Cash';
}

function mapPaymentTypeLabel(string $type): string {
    $map = [
        'down_payment'      => 'Down Payment',
        'partial_payment'   => 'Partial Payment',
        'balance_payment'   => 'Balance Clearance',
        'balance_clearance' => 'Balance Clearance',
        'full_payment'      => 'Full Payment',
    ];
    $key = strtolower(trim($type));
    return $map[$key] ?? 'Partial Payment';
}

function jsonResponse(array $data, int $statusCode = 200): never {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

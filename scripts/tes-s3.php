<?php

/**
 * Script Pengujian Koneksi S3 ESDM (StorageGRID S3 Compatible)
 *
 * Pemakaian:
 *   php scripts/tes-s3.php                       (kredensial Dev dari .env: AWS_*)
 *   BUCKET=dev-kageo-2026 php scripts/tes-s3.php
 *   PIC_ACCESS_KEY=... PIC_SECRET_KEY=... php scripts/tes-s3.php   (tes PIC opsional)
 *
 * Kredensial TIDAK boleh ditulis di file ini — ambil dari env / .env.
 */

// Baca .env project (tanpa menimpa env var yang sudah di-set di shell).
$envFile = dirname(__DIR__).'/.env';
$dotenv = [];
foreach (is_file($envFile) ? file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
    if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m)) {
        $dotenv[$m[1]] = $m[2];
    }
}
$env = fn (string $key, ?string $default = null): ?string => (getenv($key) ?: null) ?? (isset($dotenv[$key]) && $dotenv[$key] !== '' ? trim($dotenv[$key], '"\'') : null) ?? $default;

$endpoint = $env('ENDPOINT') ?? $env('AWS_ENDPOINT', 'https://s3.esdm.go.id');
$region = $env('REGION') ?? $env('AWS_DEFAULT_REGION', 'us-east-1');
$bucket = $env('BUCKET') ?? $env('AWS_BUCKET', 'dev-kageo-2026');

// Kredensial PIC (Manage Bucket) — opsional, hanya dari env var.
$picKey = $env('PIC_ACCESS_KEY');
$picSecret = $env('PIC_SECRET_KEY');

// Kredensial Dev (Manage Object dev*)
$devKey = $env('DEV_ACCESS_KEY') ?? $env('AWS_ACCESS_KEY_ID');
$devSecret = $env('DEV_SECRET_KEY') ?? $env('AWS_SECRET_ACCESS_KEY');

if (! $devKey || ! $devSecret) {
    fwrite(STDERR, "Kredensial Dev belum di-set: isi AWS_ACCESS_KEY_ID/AWS_SECRET_ACCESS_KEY di .env atau DEV_ACCESS_KEY/DEV_SECRET_KEY.\n");
    exit(1);
}

function s3_sigv4_request(string $method, string $endpoint, string $bucket, string $key, string $accessKey, string $secretKey, string $region = 'us-east-1', string $payload = ''): array
{
    $host = parse_url($endpoint, PHP_URL_HOST);
    $service = 's3';
    $algorithm = 'AWS4-HMAC-SHA256';

    $now = new DateTime('UTC');
    $amzDate = $now->format('Ymd\THis\Z');
    $dateStamp = $now->format('Ymd');

    $canonicalUri = '/';
    if ($bucket !== '') {
        $canonicalUri .= $bucket;
        if ($key !== '') {
            $canonicalUri .= '/'.ltrim($key, '/');
        }
    }

    $canonicalQueryString = '';
    $payloadHash = hash('sha256', $payload);

    $headers = [
        'content-length' => (string) strlen($payload),
        'host' => $host,
        'x-amz-content-sha256' => $payloadHash,
        'x-amz-date' => $amzDate,
    ];
    ksort($headers);

    $canonicalHeaders = '';
    $signedHeaders = [];
    foreach ($headers as $k => $v) {
        $canonicalHeaders .= strtolower($k).':'.trim($v)."\n";
        $signedHeaders[] = strtolower($k);
    }
    $signedHeadersString = implode(';', $signedHeaders);

    $canonicalRequest = implode("\n", [
        $method,
        $canonicalUri,
        $canonicalQueryString,
        $canonicalHeaders,
        $signedHeadersString,
        $payloadHash,
    ]);

    $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
    $stringToSign = implode("\n", [
        $algorithm,
        $amzDate,
        $credentialScope,
        hash('sha256', $canonicalRequest),
    ]);

    $kSecret = 'AWS4'.$secretKey;
    $kDate = hash_hmac('sha256', $dateStamp, $kSecret, true);
    $kRegion = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', $service, $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);

    $signature = hash_hmac('sha256', $stringToSign, $kSigning);

    $authHeader = "{$algorithm} Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeadersString}, Signature={$signature}";

    $requestUrl = rtrim($endpoint, '/').$canonicalUri;

    $ch = curl_init($requestUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $curlHeaders = [
        "Host: {$host}",
        "x-amz-date: {$amzDate}",
        "x-amz-content-sha256: {$payloadHash}",
        'Content-Length: '.strlen($payload),
        "Authorization: {$authHeader}",
    ];
    if ($payload !== '') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $errno = curl_errno($ch);

    return [
        'code' => $httpCode,
        'response' => $response,
        'error' => $error,
        'errno' => $errno,
        'url' => $requestUrl,
    ];
}

echo "========================================================\n";
echo " TES KONEKSI S3 OBJECT STORAGE ESDM\n";
echo " Endpoint : {$endpoint}\n";
echo " Region   : {$region}\n";
echo " Bucket   : {$bucket}\n";
echo "========================================================\n\n";

// 1. Tes Socket TCP
$host = parse_url($endpoint, PHP_URL_HOST);
$port = parse_url($endpoint, PHP_URL_PORT) ?: 443;
echo "[1] Cek Socket TCP ({$host}:{$port})...\n";
$fp = @fsockopen($host, $port, $errCode, $errStr, 3);
if ($fp) {
    fclose($fp);
    echo "    ✓ Socket terhubung (Port {$port} Terbuka)\n\n";
} else {
    echo "    ✗ Gagal terhubung ke {$host}:{$port} ({$errStr})\n";
    echo "      Catatan: Pastikan IP server/laptop sudah di-whitelist via JIRA ESDM.\n\n";
}

// 2. Tes Kredensial PIC (List All Buckets)
echo "[2] Tes Kredensial PIC (List All Buckets)...\n";
if (! $picKey || ! $picSecret) {
    echo "    - Dilewati (PIC_ACCESS_KEY/PIC_SECRET_KEY tidak di-set)\n\n";
} else {
    $picRes = s3_sigv4_request('GET', $endpoint, '', '', $picKey, $picSecret, $region);
    if ($picRes['code'] === 200) {
        echo "    ✓ Autentikasi PIC Berhasil (HTTP 200)\n";
        preg_match_all('#<Name>(.*?)</Name>#', $picRes['response'], $matches);
        $buckets = $matches[1] ?? [];
        echo '    Bucket ditemukan: '.(count($buckets) > 0 ? implode(', ', $buckets) : '(belum ada)')."\n\n";
    } else {
        echo "    ✗ HTTP {$picRes['code']}".($picRes['error'] ? " - {$picRes['error']}" : '')."\n";
        if ($picRes['response']) {
            echo '    Response: '.substr($picRes['response'], 0, 300)."\n";
        }
        echo "\n";
    }

}

// 3. Tes Kredensial Dev (Upload file test ke bucket)
echo "[3] Tes Kredensial Dev (Upload & Baca Object ke '{$bucket}')...\n";
$testContent = 'KaGeo S3 Test '.date('Y-m-d H:i:s');
$upload = s3_sigv4_request('PUT', $endpoint, $bucket, 'test-kageo.txt', $devKey, $devSecret, $region, $testContent);
if ($upload['code'] === 200) {
    echo "    ✓ Upload File Berhasil (HTTP 200)\n";

    // Baca kembali
    $read = s3_sigv4_request('GET', $endpoint, $bucket, 'test-kageo.txt', $devKey, $devSecret, $region);
    if ($read['code'] === 200) {
        echo "    ✓ Baca File Berhasil (HTTP 200): '{$read['response']}'\n\n";
    }
} else {
    echo "    ✗ Upload Gagal: HTTP {$upload['code']}\n";
    if ($upload['response']) {
        echo '    Response: '.substr($upload['response'], 0, 300)."\n\n";
    }
}

<?php

const KARIRHUB_RESET_BASE_URL = 'https://api-sandbox.kemnaker.go.id/karirhub/identity';
const KARIRHUB_RESET_TARGET_PATH = '/v2/internal/dev/accounts/reset';

function karirhub_reset_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);

    return sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20, 12)
    );
}

/**
 * Build the exact body and headers used for the outbound request.
 *
 * Optional request ID and timestamp arguments make the signing algorithm
 * deterministic for verification without weakening production requests.
 *
 * @return array{request_id:string,timestamp:string,body:string,headers:array<int,string>,signature:string}
 */
function karirhub_reset_build_request(
    string $clientId,
    string $clientSecret,
    string $email,
    ?string $requestId = null,
    ?string $timestamp = null
): array {
    $requestId = $requestId ?? karirhub_reset_uuid_v4();
    $timestamp = $timestamp ?? gmdate('Y-m-d\TH:i:s\Z');

    $body = json_encode(
        ['email' => $email],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
    $digest = base64_encode(hash('sha256', $body, true));
    $canonical = implode('|', [
        $clientId,
        $requestId,
        $timestamp,
        KARIRHUB_RESET_TARGET_PATH,
        $digest,
    ]);
    $signature = 'HMACSHA256=' . hash_hmac('sha256', $canonical, $clientSecret);

    return [
        'request_id' => $requestId,
        'timestamp' => $timestamp,
        'body' => $body,
        'signature' => $signature,
        'headers' => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Client-Id: ' . $clientId,
            'Request-Id: ' . $requestId,
            'Request-Timestamp: ' . $timestamp,
            'Signature: ' . $signature,
        ],
    ];
}

/**
 * @return array{
 *   ok:bool,
 *   http_code:int,
 *   request_id:string,
 *   response_body:string,
 *   response_json:?array,
 *   transport_error:?string
 * }
 */
function karirhub_reset_account(string $clientId, string $clientSecret, string $email): array
{
    $request = karirhub_reset_build_request($clientId, $clientSecret, $email);
    $result = [
        'ok' => false,
        'http_code' => 0,
        'request_id' => $request['request_id'],
        'response_body' => '',
        'response_json' => null,
        'transport_error' => null,
    ];

    if (!function_exists('curl_init')) {
        $result['transport_error'] = 'PHP cURL extension is not available.';
        return $result;
    }

    $ch = curl_init(KARIRHUB_RESET_BASE_URL . KARIRHUB_RESET_TARGET_PATH);
    if ($ch === false) {
        $result['transport_error'] = 'Unable to initialize the HTTP client.';
        return $result;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $request['body'],
        CURLOPT_HTTPHEADER => $request['headers'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $responseBody = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result['http_code'] = $httpCode;
    if ($responseBody === false) {
        $result['transport_error'] = $curlError !== '' ? $curlError : 'The API request failed.';
        return $result;
    }

    $result['response_body'] = (string) $responseBody;
    $decoded = json_decode((string) $responseBody, true);
    if (is_array($decoded)) {
        $result['response_json'] = $decoded;
    }
    $result['ok'] = $httpCode >= 200 && $httpCode < 300;

    return $result;
}

/**
 * Convert an API result into a safe operator-facing message.
 *
 * @param array{
 *   http_code:int,
 *   response_json:?array,
 *   transport_error:?string
 * } $apiResult
 * @return array{type:string,message:string}
 */
function karirhub_reset_result_message(array $apiResult, string $email): array
{
    $httpCode = (int) ($apiResult['http_code'] ?? 0);
    $payload = is_array($apiResult['response_json'] ?? null)
        ? $apiResult['response_json']
        : [];
    $transportError = $apiResult['transport_error'] ?? null;

    if ($transportError !== null) {
        return [
            'type' => 'danger',
            'message' => 'Tidak dapat menghubungi API Karirhub: ' . (string) $transportError,
        ];
    }
    if ($httpCode === 200 && ($payload['reset'] ?? null) === true) {
        return [
            'type' => 'success',
            'message' => 'Akun ' . $email . ' berhasil di-reset.',
        ];
    }
    if ($httpCode === 200 && ($payload['reset'] ?? null) === false) {
        return [
            'type' => 'warning',
            'message' => 'Request berhasil, tetapi tidak ada data yang dihapus. Akun mungkin tidak ditemukan atau sudah pernah di-reset.',
        ];
    }
    if ($httpCode === 401) {
        return [
            'type' => 'danger',
            'message' => 'Autentikasi API gagal. Periksa Client ID, Client Secret, dan waktu server.',
        ];
    }
    if ($httpCode === 403) {
        return [
            'type' => 'danger',
            'message' => 'Email tidak diizinkan oleh allowlist API Karirhub.',
        ];
    }
    if ($httpCode === 422) {
        return [
            'type' => 'danger',
            'message' => 'API menolak email karena data request tidak valid.',
        ];
    }
    if ($httpCode === 502) {
        return [
            'type' => 'danger',
            'message' => 'Salah satu layanan Karirhub gagal. Laporkan Request ID ini ke maintainer, lalu coba lagi.',
        ];
    }

    $description = trim((string) ($payload['error_description'] ?? ''));
    $message = 'API Karirhub mengembalikan HTTP ' . $httpCode . '.';
    if ($description !== '') {
        $message .= ' ' . $description;
    }

    return ['type' => 'danger', 'message' => $message];
}

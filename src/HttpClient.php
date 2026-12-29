<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

use SysVelox\Fiscal\Exception\ApiException;

final class HttpClient
{
    private const MAX_RETRIES = 3;
    private const RETRY_DELAY_MS = [250, 750, 1500];

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://api.sysvelox.com',
        private readonly int $timeoutSeconds = 30,
    ) {
    }

    /** @param array<string,mixed> $query */
    public function get(string $path, array $query = []): array
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        return $this->request('GET', $url);
    }

    /** @param array<string,mixed>|null $body */
    public function post(string $path, ?array $body = null, ?string $idempotencyKey = null): array
    {
        return $this->request('POST', $this->baseUrl . $path, $body, $idempotencyKey);
    }

    /** @param array<string,mixed>|null $body */
    public function put(string $path, ?array $body = null): array
    {
        return $this->request('PUT', $this->baseUrl . $path, $body);
    }

    /** @param array<string,mixed>|null $body */
    private function request(string $method, string $url, ?array $body = null, ?string $idempotencyKey = null): array
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            $ch = curl_init($url);
            $headers = [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: sysvelox-fiscal-sdk-php',
            ];
            if ($idempotencyKey !== null) {
                $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
            }

            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
                CURLOPT_FOLLOWLOCATION => false,
            ]);

            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
            }

            $responseBody = curl_exec($ch);
            $errno = curl_errno($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $isNetworkError = $errno !== 0;
            $isRetryableStatus = $statusCode === 429 || $statusCode >= 500;

            if (($isNetworkError || $isRetryableStatus) && $attempt <= self::MAX_RETRIES) {
                usleep((self::RETRY_DELAY_MS[$attempt - 1] ?? 1500) * 1000);

                continue;
            }

            if ($isNetworkError) {
                throw new ApiException('Falha de rede ao chamar a API Fiscal: curl errno ' . $errno, 0);
            }

            $decoded = $responseBody !== '' && $responseBody !== false
                ? json_decode($responseBody, true)
                : [];
            $decoded = is_array($decoded) ? $decoded : [];

            if ($statusCode >= 400) {
                // O corpo de erro da API vem como {"error": {"code", "message", "field"?}}
                // (objeto aninhado, não string solta) — ver ApiError::toResponseBody() na API.
                $erro = is_array($decoded['error'] ?? null) ? $decoded['error'] : [];

                throw new ApiException(
                    $erro['message'] ?? ('Erro HTTP ' . $statusCode),
                    $statusCode,
                    $erro['code'] ?? null,
                    $decoded,
                );
            }

            return $decoded;
        }
    }
}

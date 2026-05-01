<?php

namespace App\Service\Billing;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LexofficeApiClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, string $apiKey, array $payload = []): array
    {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');

        $options = [
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ];

        if ($payload !== []) {
            $options['json'] = $payload;
        }

        try {
            $response = $this->httpClient->request($method, $url, $options);
            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
            $decoded = $content !== '' ? json_decode($content, true) : null;

            return [
                'ok' => $statusCode >= 200 && $statusCode < 300,
                'statusCode' => $statusCode,
                'data' => is_array($decoded) ? $decoded : ['raw' => $content],
            ];
        } catch (TransportExceptionInterface $e) {
            return [
                'ok' => false,
                'statusCode' => 0,
                'data' => ['error' => $e->getMessage()],
            ];
        }
    }
}


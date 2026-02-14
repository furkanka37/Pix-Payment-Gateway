<?php

namespace Botble\PIX\Services\Clients;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class OpenPixClient
{
    protected function appId(): string
    {
        return (string) get_payment_setting('openpix_app_id', PIX_PAYMENT_METHOD_NAME);
    }

    protected function isSandbox(): bool
    {
        return (string) get_payment_setting('openpix_sandbox', PIX_PAYMENT_METHOD_NAME, '0') === '1';
    }

    public function baseUrl(): string
    {
        // Woovi sandbox base URL is api.woovi-sandbox.com
        return $this->isSandbox() ? 'https://api.woovi-sandbox.com' : 'https://api.openpix.com.br';
    }

    protected function http(array $headers = []): PendingRequest
    {
        return Http::timeout(20)
            ->retry(2, 250)
            ->withHeaders(array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ], $headers));
    }

    public function createCharge(array $payload): array
    {
        $payload = array_filter($payload, fn ($v) => $v !== null);

        // OpenPix uses AppID in Authorization.
        $headers = ['Authorization' => $this->appId()];
        $response = $this->http($headers)->post($this->baseUrl() . '/api/v1/charge', $payload);

        // Some deployments accept Bearer.
        if ($response->status() === 401) {
            $response = $this->http(['Authorization' => 'Bearer ' . $this->appId()])->post($this->baseUrl() . '/api/v1/charge', $payload);
        }

        if (! $response->successful()) {
            $message = (string) Arr::get($response->json(), 'error', $response->body());
            throw new \RuntimeException('OpenPix createCharge failed: ' . $message);
        }

        return $response->json() ?: [];
    }

    public function getCharge(string $idOrCorrelationId): array
    {
        $idOrCorrelationId = urlencode($idOrCorrelationId);

        $headers = ['Authorization' => $this->appId()];
        $response = $this->http($headers)->get($this->baseUrl() . '/api/v1/charge/' . $idOrCorrelationId);

        if ($response->status() === 401) {
            $response = $this->http(['Authorization' => 'Bearer ' . $this->appId()])->get($this->baseUrl() . '/api/v1/charge/' . $idOrCorrelationId);
        }

        if (! $response->successful()) {
            $message = (string) Arr::get($response->json(), 'error', $response->body());
            throw new \RuntimeException('OpenPix getCharge failed: ' . $message);
        }

        return $response->json() ?: [];
    }

    public function webhookAuthorization(): ?string
    {
        $auth = (string) get_payment_setting('openpix_webhook_authorization', PIX_PAYMENT_METHOD_NAME);

        return $auth !== '' ? $auth : null;
    }
}

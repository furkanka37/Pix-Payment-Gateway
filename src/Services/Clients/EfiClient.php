<?php

namespace Botble\PIX\Services\Clients;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class EfiClient
{
    protected function isSandbox(): bool
    {
        return (string) get_payment_setting('efi_sandbox', PIX_PAYMENT_METHOD_NAME, '0') === '1';
    }

    public function baseUrl(): string
    {
        return $this->isSandbox()
            ? 'https://pix-h.api.efipay.com.br'
            : 'https://pix.api.efipay.com.br';
    }

    protected function clientId(): string
    {
        return (string) get_payment_setting('efi_client_id', PIX_PAYMENT_METHOD_NAME);
    }

    protected function clientSecret(): string
    {
        return (string) get_payment_setting('efi_client_secret', PIX_PAYMENT_METHOD_NAME);
    }

    /**
     * mTLS certificate path.
     * - Recommended: .p12/.pfx from Efí portal.
     * - Alternative: a .pem that contains cert+key.
     */
    protected function certificatePath(): string
    {
        return (string) get_payment_setting('efi_certificate_path', PIX_PAYMENT_METHOD_NAME);
    }

    /**
     * Optional private key path (for PEM setups when cert and key are separate files).
     */
    protected function privateKeyPath(): string
    {
        return (string) get_payment_setting('efi_private_key_path', PIX_PAYMENT_METHOD_NAME);
    }

    protected function certificatePassword(): string
    {
        return (string) get_payment_setting('efi_certificate_password', PIX_PAYMENT_METHOD_NAME);
    }

    protected function privateKeyPassphrase(): string
    {
        return (string) get_payment_setting('efi_private_key_passphrase', PIX_PAYMENT_METHOD_NAME);
    }

    protected function pixKey(): string
    {
        return (string) get_payment_setting('efi_pix_key', PIX_PAYMENT_METHOD_NAME);
    }

    public function getAccessToken(): string
    {
        $cacheKey = 'pix:efi:token:' . md5($this->baseUrl() . '|' . $this->clientId());

        return Cache::remember($cacheKey, now()->addMinutes(50), function () {
            $url = $this->baseUrl() . '/oauth/token';

            $headers = [
                'Authorization: Basic ' . base64_encode($this->clientId() . ':' . $this->clientSecret()),
                'Content-Type: application/json',
                'Accept: application/json',
            ];

            $response = $this->curlJson('POST', $url, ['grant_type' => 'client_credentials'], $headers);

            $token = (string) Arr::get($response, 'access_token');
            if (! $token) {
                throw new \RuntimeException('Efí OAuth token missing in response');
            }

            return $token;
        });
    }

    public function createCharge(string $txid, float $amount, string $description, int $expirationSeconds): array
    {
        $body = [
            'calendario' => [
                'expiracao' => $expirationSeconds,
            ],
            'valor' => [
                'original' => number_format($amount, 2, '.', ''),
            ],
            'chave' => $this->pixKey(),
            'solicitacaoPagador' => $description,
        ];

        $charge = $this->request('PUT', '/v2/cob/' . $txid, $body);

        $locId = (int) Arr::get($charge, 'loc.id', 0);
        $qrcode = [];
        if ($locId > 0) {
            $qrcode = $this->request('GET', '/v2/loc/' . $locId . '/qrcode');
        }

        $img = (string) Arr::get($qrcode, 'imagemQrcode', '');
        $qrImage = null;
        if ($img) {
            $qrImage = str_starts_with($img, 'data:image') ? $img : ('data:image/png;base64,' . $img);
        }

        return array_merge($charge, [
            'qrcode' => Arr::get($qrcode, 'qrcode'),
            'qr_image' => $qrImage,
            'linkVisualizacao' => Arr::get($qrcode, 'linkVisualizacao'),
        ]);
    }

    public function getCharge(string $txid): array
    {
        return $this->request('GET', '/v2/cob/' . $txid);
    }

    protected function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl() . $path;

        $headers = [
            'Authorization: Bearer ' . $this->getAccessToken(),
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        return $this->curlJson($method, $url, $body, $headers);
    }

    protected function curlJson(string $method, string $url, ?array $body, array $headers): array
    {
        $ch = curl_init();

        $payload = $body !== null ? json_encode($body, JSON_UNESCAPED_UNICODE) : null;

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $certPath = $this->certificatePath();
        if (! $certPath || ! file_exists($certPath)) {
            throw new \RuntimeException('Efí certificate not found: ' . $certPath);
        }

        $ext = strtolower(pathinfo($certPath, PATHINFO_EXTENSION));
        if (in_array($ext, ['p12', 'pfx'], true)) {
            curl_setopt($ch, CURLOPT_SSLCERTTYPE, 'P12');
        }

        curl_setopt($ch, CURLOPT_SSLCERT, $certPath);

        $pass = $this->certificatePassword();
        if ($pass !== '') {
            curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $pass);
        }

        // Optional separate key
        $keyPath = $this->privateKeyPath();
        if ($keyPath) {
            if (! file_exists($keyPath)) {
                throw new \RuntimeException('Efí private key not found: ' . $keyPath);
            }
            curl_setopt($ch, CURLOPT_SSLKEY, $keyPath);

            $keyPass = $this->privateKeyPassphrase();
            if ($keyPass !== '') {
                curl_setopt($ch, CURLOPT_SSLKEYPASSWD, $keyPass);
            }
        }

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException('Efí request failed: ' . $err);
        }

        $decoded = json_decode($raw, true);

        if ($status < 200 || $status >= 300) {
            $msg = is_array($decoded) ? (string) Arr::get($decoded, 'mensagem', Arr::get($decoded, 'message', $raw)) : $raw;
            throw new \RuntimeException('Efí API error (' . $status . '): ' . $msg);
        }

        return is_array($decoded) ? $decoded : [];
    }
}

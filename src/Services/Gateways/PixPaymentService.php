<?php

namespace Botble\PIX\Services\Gateways;

use Botble\Base\Facades\BaseHelper;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Models\Payment;
use Botble\Payment\Supports\PaymentHelper;
use Botble\PIX\Models\PixTransaction;
use Botble\PIX\Services\Clients\EfiClient;
use Botble\PIX\Services\Clients\OpenPixClient;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Facades\OrderHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PixPaymentService
{
    public function supportedCurrencyCodes(): array
    {
        return ['BRL'];
    }

    public function provider(): string
    {
        return PIX_PROVIDER_OPENPIX;
    }

    public function isEnabledAndConfigured(): bool
    {
        if ((int) get_payment_setting('status', PIX_PAYMENT_METHOD_NAME) !== 1) {
            return false;
        }

        return (bool) get_payment_setting('openpix_app_id', PIX_PAYMENT_METHOD_NAME);
    }

    /**
     * Start a PIX payment and return a checkout URL.
     */
    public function execute(array $paymentData): string
    {
        $amount = (float) ($paymentData['amount'] ?? 0);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Invalid amount');
        }

        $checkoutToken = (string) Arr::get($paymentData, 'checkout_token', '');

        $expirationMinutes = (int) get_payment_setting('expiration_minutes', PIX_PAYMENT_METHOD_NAME, 30);
        $expirationMinutes = $expirationMinutes > 0 ? $expirationMinutes : 30;

        // Token: used as OpenPix correlationID and Efí txid.
        $token = $this->makeToken();

        $orderIds = Arr::get($paymentData, 'order_id');
        $orderIds = is_array($orderIds) ? $orderIds : [$orderIds];

        $currency = strtoupper((string) ($paymentData['currency'] ?? 'BRL'));

        $description = (string) ($paymentData['description'] ?? '');
        if (! $description) {
            $description = 'Order ' . implode(',', array_filter($orderIds));
        }

        $provider = $this->provider();

        $tx = new PixTransaction();
        $tx->fill([
            'token' => $token,
            'provider' => $provider,
            'amount' => $amount,
            'currency' => $currency,
            'order_ids' => $orderIds,
            'checkout_token' => $checkoutToken,
            'status' => 'pending',
            'expires_at' => now()->addMinutes($expirationMinutes),
        ]);

        $result = null;

        if ($provider === PIX_PROVIDER_OPENPIX) {
            $result = $this->openPixClient()->createCharge([
                'correlationID' => $token,
                'value' => (int) round($amount * 100),
                'comment' => Str::limit($description, 140, ''),
                'customer' => $this->extractOpenPixCustomer($paymentData),
            ]);

            $tx->provider_reference = (string) Arr::get($result, 'charge.id', Arr::get($result, 'charge.correlationID', $token));

            $tx->brcode = (string) Arr::get($result, 'charge.paymentMethods.pix.brCode', Arr::get($result, 'charge.brCode'));
            $tx->qr_image = (string) Arr::get($result, 'charge.paymentMethods.pix.qrCodeImage', Arr::get($result, 'charge.qrCodeImage'));
        } elseif ($provider === PIX_PROVIDER_EFI) {
            $result = $this->efiClient()->createCharge($token, $amount, $description, $expirationMinutes * 60);

            $tx->provider_reference = $token;
            $tx->brcode = (string) Arr::get($result, 'pixCopiaECola', Arr::get($result, 'qrcode', ''));

            $qrImage = Arr::get($result, 'qr_image');
            if (is_string($qrImage) && $qrImage !== '') {
                $tx->qr_image = $qrImage;
            }
        } else {
            throw new \RuntimeException('Unsupported PIX provider');
        }

        if (! $tx->brcode) {
            $tx->brcode = (string) Arr::get($result, 'charge.paymentMethods.pix.brCode', '');
        }

        if (! $tx->brcode) {
            throw new \RuntimeException('PIX charge created but BR Code is missing.');
        }

        $tx->metadata = [
            'provider_response' => $result,
            'payment_data' => [
                'customer_id' => Arr::get($paymentData, 'customer_id'),
                'customer_type' => Arr::get($paymentData, 'customer_type'),
                'payment_fee' => Arr::get($paymentData, 'payment_fee', 0),
            ],
        ];

        $tx->save();

        return route('payments.pix.checkout', ['token' => $token]);
    }

    public function getReturnUrl(PixTransaction $tx): string
    {
        if ($tx->checkout_token) {
            return PaymentHelper::getRedirectURL($tx->checkout_token);
        }

        $orderToken = $this->resolveOrderToken($tx);
        if ($orderToken) {
            return PaymentHelper::getRedirectURL($orderToken);
        }

        return url('/');
    }

    public function getCancelUrl(PixTransaction $tx): string
    {
        if ($tx->checkout_token) {
            return PaymentHelper::getCancelURL($tx->checkout_token);
        }

        $orderToken = $this->resolveOrderToken($tx);
        if ($orderToken) {
            return PaymentHelper::getCancelURL($orderToken);
        }

        return url('/');
    }

    public function refreshStatus(PixTransaction $tx): PixTransaction
    {
        if ($tx->isPaid()) {
            return $tx;
        }

        if ($tx->isExpired()) {
            $tx->status = 'expired';
            $tx->save();

            return $tx;
        }

        try {
            if ($tx->provider === PIX_PROVIDER_OPENPIX) {
                $charge = $this->openPixClient()->getCharge($tx->token);
                $status = strtoupper((string) Arr::get($charge, 'charge.status', ''));
                $pixStatus = strtoupper((string) Arr::get($charge, 'charge.paymentMethods.pix.status', ''));

                $isPaid = in_array($status, ['COMPLETED', 'PAID', 'CONFIRMED'], true)
                    || in_array($pixStatus, ['COMPLETED', 'PAID', 'CONFIRMED'], true);

                $tx->metadata = array_merge((array) $tx->metadata, [
                    'last_poll' => now()->toISOString(),
                    'last_charge' => $charge,
                ]);

                if ($isPaid) {
                    $this->markAsPaid($tx);
                } else {
                    $tx->save();
                }

                return $tx;
            }

            if ($tx->provider === PIX_PROVIDER_EFI) {
                $cob = $this->efiClient()->getCharge($tx->token);
                $status = strtoupper((string) Arr::get($cob, 'status', ''));

                $tx->metadata = array_merge((array) $tx->metadata, [
                    'last_poll' => now()->toISOString(),
                    'last_cob' => $cob,
                ]);

                if ($status === 'CONCLUIDA' || $status === 'COMPLETED') {
                    $this->markAsPaid($tx);
                } else {
                    $tx->save();
                }

                return $tx;
            }
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
        }

        return $tx;
    }

    public function markAsPaid(PixTransaction $tx): void
    {
        DB::transaction(function () use ($tx): void {
            $tx->refresh();
            if ($tx->isPaid()) {
                return;
            }

            $orderIds = $this->resolveOrderIds($tx);

            $tx->status = 'completed';
            $tx->paid_at = now();
            if ($orderIds && $tx->order_ids !== $orderIds) {
                $tx->order_ids = $orderIds;
            }
            $tx->save();

            $existing = Payment::query()
                ->where('payment_channel', PIX_PAYMENT_METHOD_NAME)
                ->where('charge_id', $tx->token)
                ->first();

            if ($existing) {
                if ($existing->status !== PaymentStatusEnum::COMPLETED) {
                    $existing->status = PaymentStatusEnum::COMPLETED;
                    $existing->save();
                }

                do_action(PAYMENT_ACTION_PAYMENT_PROCESSED, [
                    'charge_id' => $tx->token,
                    'order_id' => $existing->order_id,
                ]);

                return;
            }

            $metaPaymentData = (array) Arr::get($tx->metadata, 'payment_data', []);

            do_action(PAYMENT_ACTION_PAYMENT_PROCESSED, [
                'amount' => $tx->amount,
                'currency' => $tx->currency,
                'charge_id' => $tx->token,
                'order_id' => $orderIds ?: $tx->order_ids,
                'customer_id' => Arr::get($metaPaymentData, 'customer_id'),
                'customer_type' => Arr::get($metaPaymentData, 'customer_type'),
                'payment_channel' => PIX_PAYMENT_METHOD_NAME,
                'status' => PaymentStatusEnum::COMPLETED,
                'payment_fee' => Arr::get($metaPaymentData, 'payment_fee', 0),
            ]);
        });
    }

    protected function resolveOrderIds(PixTransaction $tx): array
    {
        $orderIds = array_values(array_filter((array) $tx->order_ids));
        if ($orderIds) {
            return $orderIds;
        }

        if (! $tx->checkout_token) {
            return [];
        }

        if (! function_exists('is_plugin_active') || ! is_plugin_active('ecommerce')) {
            return [];
        }

        if (! class_exists(Order::class) || ! class_exists(OrderHelper::class)) {
            return [];
        }

        return Order::query()
            ->where('token', $tx->checkout_token)
            ->pluck('id')
            ->all();
    }

    protected function resolveOrderToken(PixTransaction $tx): ?string
    {
        $orderIds = array_values(array_filter((array) $tx->order_ids));
        if (! $orderIds) {
            $orderIds = $this->resolveOrderIds($tx);
        }

        if (! $orderIds) {
            return null;
        }

        if (! function_exists('is_plugin_active') || ! is_plugin_active('ecommerce')) {
            return null;
        }

        if (! class_exists(Order::class)) {
            return null;
        }

        return (string) Order::query()->whereIn('id', $orderIds)->value('token');
    }

    protected function makeToken(): string
    {
        // 32 hex chars (fits Efí txid requirements).
        return bin2hex(random_bytes(16));
    }

    protected function extractOpenPixCustomer(array $paymentData): ?array
    {
        $name = (string) Arr::get($paymentData, 'address.name', Arr::get($paymentData, 'name', ''));
        $email = (string) Arr::get($paymentData, 'address.email', Arr::get($paymentData, 'email', Arr::get($paymentData, 'customer_email', '')));
        $phone = preg_replace('/\D+/', '', (string) Arr::get($paymentData, 'address.phone', Arr::get($paymentData, 'phone', '')));

        $customer = array_filter([
            'name' => $name ?: null,
            'email' => $email ?: null,
            'phone' => $phone ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        return $customer ?: null;
    }

    public function openPixClient(): OpenPixClient
    {
        return app(OpenPixClient::class);
    }

    public function efiClient(): EfiClient
    {
        return app(EfiClient::class);
    }
}

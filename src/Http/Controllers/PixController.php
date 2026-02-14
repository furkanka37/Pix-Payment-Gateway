<?php

namespace Botble\PIX\Http\Controllers;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Payment\Supports\PaymentHelper;
use Botble\PIX\Models\PixTransaction;
use Botble\PIX\Services\Gateways\PixPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PixController extends BaseController
{
    protected function logWebhook(array $data): void
    {
        PaymentHelper::log(PIX_PAYMENT_METHOD_NAME, [], $data);
    }

    public function checkout(string $token, PixPaymentService $service)
    {
        $tx = PixTransaction::query()->where('token', $token)->firstOrFail();

        // Light status refresh when user lands here
        try {
            $service->refreshStatus($tx);
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
        }

        $returnUrl = $service->getReturnUrl($tx);
        $cancelUrl = $service->getCancelUrl($tx);

        return view('plugins/pix::checkout', compact('tx', 'returnUrl', 'cancelUrl'));
    }

    public function status(string $token, Request $request, PixPaymentService $service): JsonResponse
    {
        $tx = PixTransaction::query()->where('token', $token)->first();

        if (! $tx) {
            return response()->json(['error' => true, 'message' => 'Not found'], 404);
        }

        $service->refreshStatus($tx);

        if ($tx->status === 'completed') {
            $redirect = $service->getReturnUrl($tx);

            return response()->json([
                'error' => false,
                'status' => 'completed',
                'token' => $tx->token,
                'redirect' => $redirect . (str_contains($redirect, '?') ? '&' : '?') . 'charge_id=' . $tx->token,
                'expires_at' => optional($tx->expires_at)->toISOString(),
                'paid_at' => optional($tx->paid_at)->toISOString(),
            ]);
        }

        if ($tx->status === 'expired') {
            $redirect = $service->getCancelUrl($tx);

            return response()->json([
                'error' => false,
                'status' => 'expired',
                'token' => $tx->token,
                'redirect' => $redirect,
                'expires_at' => optional($tx->expires_at)->toISOString(),
            ]);
        }

        return response()->json([
            'error' => false,
            'status' => 'pending',
            'token' => $tx->token,
            'expires_at' => optional($tx->expires_at)->toISOString(),
        ]);
    }

    public function openpixWebhook(Request $request, PixPaymentService $service)
    {
        try {
            $auth = $service->openPixClient()->webhookAuthorization();

            if ($auth) {
                $received = (string) ($request->header('Authorization') ?? $request->header('authorization') ?? '');

                // Some providers send "Bearer <secret>"; accept both.
                $receivedPlain = str_starts_with($received, 'Bearer ') ? trim(substr($received, 7)) : $received;

                if (! hash_equals($auth, $receivedPlain) && ! hash_equals($auth, $received)) {
                    $this->logWebhook(['webhook_error' => 'OpenPix unauthorized']);

                    return response('Unauthorized', 401);
                }
            }

            $payload = $request->all();
            $this->logWebhook(['webhook' => 'openpix', 'payload' => $payload]);

            $token = (string) Arr::get($payload, 'charge.correlationID', Arr::get($payload, 'charge.correlationId', Arr::get($payload, 'correlationID', '')));

            if (! $token) {
                return response('OK', 200);
            }

            $tx = PixTransaction::query()->where('token', $token)->first();
            if (! $tx) {
                return response('OK', 200);
            }

            // Confirm with API (more reliable than trusting webhook payload)
            $charge = $service->openPixClient()->getCharge($token);
            $status = strtoupper((string) Arr::get($charge, 'charge.status', ''));
            $pixStatus = strtoupper((string) Arr::get($charge, 'charge.paymentMethods.pix.status', ''));

            $isPaid = in_array($status, ['COMPLETED', 'PAID', 'CONFIRMED'], true)
                || in_array($pixStatus, ['COMPLETED', 'PAID', 'CONFIRMED'], true);

            $tx->metadata = array_merge((array) $tx->metadata, [
                'webhook_openpix' => $payload,
                'last_charge' => $charge,
            ]);
            $tx->save();

            if ($isPaid) {
                $service->markAsPaid($tx);
            }

            return response('OK', 200);
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
            $this->logWebhook(['webhook_error' => 'OpenPix exception', 'message' => $e->getMessage()]);

            return response('OK', 200);
        }
    }

    public function efiWebhook(Request $request, PixPaymentService $service)
    {
        try {
            // Optional hardening if you are using Efí's "skip mTLS" option.
            $expectedHmac = (string) get_payment_setting('efi_webhook_hmac', PIX_PAYMENT_METHOD_NAME, '');
            if ($expectedHmac !== '') {
                $received = (string) $request->query('hmac', '');
                if (! hash_equals($expectedHmac, $received)) {
                    $this->logWebhook(['webhook_error' => 'Efí invalid hmac']);

                    return response('Unauthorized', 401);
                }
            }

            $allowedIps = (string) get_payment_setting('efi_webhook_allowed_ips', PIX_PAYMENT_METHOD_NAME, '');
            if ($allowedIps !== '') {
                $ips = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $allowedIps) ?: [])));
                if ($ips && ! in_array($request->ip(), $ips, true)) {
                    $this->logWebhook(['webhook_error' => 'Efí blocked ip', 'ip' => $request->ip()]);

                    return response('Unauthorized', 401);
                }
            }

            $payload = $request->all();
            $this->logWebhook(['webhook' => 'efi', 'payload' => $payload]);

            $txid = (string) Arr::get($payload, 'pix.0.txid', '');
            if (! $txid) {
                // Some payloads may have txid in a different path.
                $txid = (string) Arr::get($payload, 'txid', '');
            }

            if (! $txid) {
                return response('OK', 200);
            }

            $tx = PixTransaction::query()->where('token', $txid)->first();
            if (! $tx) {
                return response('OK', 200);
            }

            $cob = $service->efiClient()->getCharge($txid);
            $status = strtoupper((string) Arr::get($cob, 'status', ''));

            $tx->metadata = array_merge((array) $tx->metadata, [
                'webhook_efi' => $payload,
                'last_cob' => $cob,
            ]);
            $tx->save();

            if ($status === 'CONCLUIDA' || $status === 'COMPLETED') {
                $service->markAsPaid($tx);
            }

            return response('OK', 200);
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
            $this->logWebhook(['webhook_error' => 'Efí exception', 'message' => $e->getMessage()]);

            return response('OK', 200);
        }
    }
}

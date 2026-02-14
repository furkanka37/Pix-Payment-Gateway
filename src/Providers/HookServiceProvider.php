<?php

namespace Botble\PIX\Providers;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Facades\Html;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Facades\PaymentMethods;
use Botble\Payment\Models\Payment;
use Botble\PIX\Forms\PixPaymentMethodForm;
use Botble\PIX\Models\PixTransaction;
use Botble\PIX\Services\Gateways\PixPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        add_filter(PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS, [$this, 'registerPixMethod'], 11, 2);
        add_filter(PAYMENT_FILTER_AFTER_POST_CHECKOUT, [$this, 'checkoutWithPix'], 11, 2);

        add_filter(PAYMENT_METHODS_SETTINGS_PAGE, [$this, 'addPaymentSettings'], 95);

        add_filter(BASE_FILTER_ENUM_ARRAY, function ($values, $class) {
            if ($class == PaymentMethodEnum::class) {
                $values['PIX'] = PIX_PAYMENT_METHOD_NAME;
            }

            return $values;
        }, 20, 2);

        add_filter(BASE_FILTER_ENUM_LABEL, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == PIX_PAYMENT_METHOD_NAME) {
                $value = 'Pix';
            }

            return $value;
        }, 20, 2);

        add_filter(BASE_FILTER_ENUM_HTML, function ($value, $class) {
            if ($class == PaymentMethodEnum::class && $value == PIX_PAYMENT_METHOD_NAME) {
                $value = Html::tag('span', PaymentMethodEnum::getLabel($value), ['class' => 'label-success status-label'])->toHtml();
            }

            return $value;
        }, 20, 2);

        add_filter(PAYMENT_FILTER_PAYMENT_INFO_DETAIL, function ($data, $payment) {
            if ($payment instanceof Payment && $payment->payment_channel === PIX_PAYMENT_METHOD_NAME) {
                try {
                    $tx = PixTransaction::query()->where('token', $payment->charge_id)->first();

                    $data .= view('plugins/pix::detail', [
                        'tx' => $tx,
                        'paymentModel' => $payment,
                    ])->render();
                } catch (\Throwable $e) {
                    BaseHelper::logError($e);
                }
            }

            return $data;
        }, 20, 2);
    }

    public function addPaymentSettings(?string $settings): string
    {
        return $settings . PixPaymentMethodForm::create()->renderForm();
    }

    public function registerPixMethod(?string $html, array $data): string
    {
        $service = app(PixPaymentService::class);

        if (! $service->isEnabledAndConfigured()) {
            return $html;
        }

                    $data['name'] = $data['name'] ?? PIX_PAYMENT_METHOD_NAME;
        $data['supportedCurrencies'] = $data['supportedCurrencies'] ?? ['BRL'];

        PaymentMethods::method(PIX_PAYMENT_METHOD_NAME, [
            'html' => view('plugins/pix::methods', $data)->render(),
            'logo' => url('vendor/core/plugins/pix/images/pix.svg'),
        ]);

        return $html;
    }

    public function checkoutWithPix(array $data, Request $request): array
    {
        if (($data['type'] ?? null) !== PIX_PAYMENT_METHOD_NAME) {
            return $data;
        }

        $service = app(PixPaymentService::class);

        if (! $service->isEnabledAndConfigured()) {
            $data['error'] = true;
            $data['message'] = trans('plugins/pix::pix.not_configured');

            return $data;
        }

        $paymentData = apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request);

        if (strtoupper((string) ($paymentData['currency'] ?? '')) !== 'BRL') {
            $data['error'] = true;
            $data['message'] = trans('plugins/pix::pix.brl_only');

            return $data;
        }

        try {
            $data['checkoutUrl'] = $service->execute($paymentData);
        } catch (\Throwable $e) {
            BaseHelper::logError($e);
            $data['error'] = true;
            $data['message'] = $e->getMessage() ?: trans('plugins/pix::pix.payment_failed');
        }

        return $data;
    }
}

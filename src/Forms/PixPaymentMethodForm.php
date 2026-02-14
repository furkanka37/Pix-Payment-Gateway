<?php

namespace Botble\PIX\Forms;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Payment\Concerns\Forms\HasAvailableCountriesField;
use Botble\Payment\Forms\PaymentMethodForm;

class PixPaymentMethodForm extends PaymentMethodForm
{
    use HasAvailableCountriesField;

    protected function applyPaymentLogoWidth(string $width): static
    {
        if (method_exists(PaymentMethodForm::class, 'paymentLogoWidth')) {
            return $this->paymentLogoWidth($width);
        }

        $this->setFormOption('payment_logo_width', $width);

        return $this;
    }

    protected function paymentLogoDefault(string $logo): static
    {
        $this->setFormOption('payment_logo_default', $logo);

        return $this;
    }

    public function setup(): void
    {
        parent::setup();

        $this
            ->paymentId(PIX_PAYMENT_METHOD_NAME)
            ->paymentName('Pix')
            ->paymentDescription(trans('plugins/pix::pix.payment_description', ['name' => 'Pix']))
            ->paymentLogo(url('vendor/core/plugins/pix/images/pix-wordmark.png') . '?v=20260213b')
            ->paymentLogoDefault(url('vendor/core/plugins/pix/images/pix-wordmark.png') . '?v=20260213b')
            ->applyPaymentLogoWidth('5.3rem')
            ->paymentFeeField(PIX_PAYMENT_METHOD_NAME)
            ->paymentUrl('https://www.bcb.gov.br/estabilidadefinanceira/pix')
            ->paymentInstructions(view('plugins/pix::instructions')->render())

            // OpenPix
            ->add(
                'payment_pix_openpix_app_id',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/pix::pix.openpix_app_id'))
                    ->value(BaseHelper::hasDemoModeEnabled() ? '*******************************' : get_payment_setting('openpix_app_id', PIX_PAYMENT_METHOD_NAME))
                    ->placeholder('AppID')
                    ->attributes(['data-counter' => 400])
            )
            ->add(
                'payment_pix_openpix_sandbox',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/pix::pix.openpix_sandbox'))
                    ->choices(['0' => trans('plugins/pix::pix.no'), '1' => trans('plugins/pix::pix.yes')])
                    ->selected(get_payment_setting('openpix_sandbox', PIX_PAYMENT_METHOD_NAME, '0'))
                    ->helperText(trans('plugins/pix::pix.openpix_sandbox_help'))
            )
            ->add(
                'payment_pix_openpix_webhook_authorization',
                'password',
                TextFieldOption::make()
                    ->label(trans('plugins/pix::pix.openpix_webhook_authorization'))
                    ->value(BaseHelper::hasDemoModeEnabled() ? '*******************************' : get_payment_setting('openpix_webhook_authorization', PIX_PAYMENT_METHOD_NAME))
                    ->helperText(trans('plugins/pix::pix.openpix_webhook_help'))
            )

            // Shared
            ->add(
                'payment_pix_expiration_minutes',
                TextField::class,
                TextFieldOption::make()
                    ->label(trans('plugins/pix::pix.expiration_minutes'))
                    ->helperText(trans('plugins/pix::pix.expiration_minutes_help'))
                    ->value(get_payment_setting('expiration_minutes', PIX_PAYMENT_METHOD_NAME, 30))
            )
            ->add(
                'payment_pix_checkout_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/pix::pix.checkout_image'))
                    ->helperText(trans('plugins/pix::pix.checkout_image_help'))
                    ->value(get_payment_setting('checkout_image', PIX_PAYMENT_METHOD_NAME))
            )
            ->add(
                'payment_pix_checkout_promo_image',
                MediaImageField::class,
                MediaImageFieldOption::make()
                    ->label(trans('plugins/pix::pix.checkout_promo_image'))
                    ->helperText(trans('plugins/pix::pix.checkout_promo_image_help'))
                    ->value(get_payment_setting('checkout_promo_image', PIX_PAYMENT_METHOD_NAME))
            )
            ->add(
                'payment_pix_show_checkout_logo',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/pix::pix.show_checkout_logo'))
                    ->choices(['1' => trans('plugins/pix::pix.yes'), '0' => trans('plugins/pix::pix.no')])
                    ->selected(get_payment_setting('show_checkout_logo', PIX_PAYMENT_METHOD_NAME, '1'))
            )
            ->add(
                'payment_pix_show_checkout_provider_token',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/pix::pix.show_checkout_provider_token'))
                    ->choices(['1' => trans('plugins/pix::pix.yes'), '0' => trans('plugins/pix::pix.no')])
                    ->selected(get_payment_setting('show_checkout_provider_token', PIX_PAYMENT_METHOD_NAME, '1'))
            )
            ->add(
                'payment_pix_show_checkout_expires_at',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/pix::pix.show_checkout_expires_at'))
                    ->choices(['1' => trans('plugins/pix::pix.yes'), '0' => trans('plugins/pix::pix.no')])
                    ->selected(get_payment_setting('show_checkout_expires_at', PIX_PAYMENT_METHOD_NAME, '1'))
            )
            ->add(
                'payment_pix_show_checkout_promo_image',
                SelectField::class,
                SelectFieldOption::make()
                    ->label(trans('plugins/pix::pix.show_checkout_promo_image'))
                    ->choices(['1' => trans('plugins/pix::pix.yes'), '0' => trans('plugins/pix::pix.no')])
                    ->selected(get_payment_setting('show_checkout_promo_image', PIX_PAYMENT_METHOD_NAME, '1'))
            )
            ->addAvailableCountriesField(PIX_PAYMENT_METHOD_NAME);
    }
}


@if (get_payment_setting('status', PIX_PAYMENT_METHOD_NAME) == 1)
    <style>
        @media (max-width: 768px) {
            #payment-pix + label {
                display: block;
                padding-right: 4.75rem;
            }
        }
    </style>

    <x-plugins-payment::payment-method
        :name="PIX_PAYMENT_METHOD_NAME"
        paymentName="Pix"
        :supportedCurrencies="['BRL']"
    >
        <x-slot name="currencyNotSupportedMessage">
            <p class="mt-1 mb-0">
                {{ trans('plugins/pix::pix.brl_only') }}
            </p>
        </x-slot>
    </x-plugins-payment::payment-method>
@endif

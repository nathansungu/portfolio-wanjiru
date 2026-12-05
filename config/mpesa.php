<?php

/*
| Safaricom Daraja (M-Pesa Express / STK Push). All secrets come from .env.
| The customer receives the PIN prompt on their phone; Safaricom then calls
| our callback URL with the result.
*/
return [

    /** `demo` is refused in production. */
    'driver' => env('PAYMENT_DRIVER', 'mpesa'),

    /** sandbox | production */
    'env' => env('MPESA_ENV', 'sandbox'),

    'consumer_key' => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

    /** Paybill / till number and its Lipa Na M-Pesa Online passkey. */
    'shortcode' => env('MPESA_SHORTCODE'),
    'passkey' => env('MPESA_PASSKEY'),

    /** CustomerPayBillOnline (paybill) or CustomerBuyGoodsOnline (till). */
    'transaction_type' => env('MPESA_TRANSACTION_TYPE', 'CustomerPayBillOnline'),

    /**
     * Long random string that is part of the callback URL path. Safaricom does
     * not sign callbacks, so the URL itself is the shared secret.
     */
    'callback_token' => env('MPESA_CALLBACK_TOKEN'),

    /** Public https base for the callback (e.g. an ngrok URL locally). Defaults to APP_URL. */
    'callback_base' => env('MPESA_CALLBACK_BASE_URL'),

    /** Minutes before an unanswered prompt is given up on. */
    'pending_timeout_minutes' => (int) env('MPESA_PENDING_TIMEOUT', 10),

    'base_urls' => [
        'sandbox' => 'https://sandbox.safaricom.co.ke',
        'production' => 'https://api.safaricom.co.ke',
    ],
];

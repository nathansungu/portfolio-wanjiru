<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Safaricom Daraja "M-Pesa Express" (STK Push): the customer approves on their own phone. */
class MpesaGateway implements PaymentGateway
{
    public function initiate(Order $order): PaymentResult
    {
        try {
            $timestamp = now('Africa/Nairobi')->format('YmdHis');

            $response = $this->http()->post('/mpesa/stkpush/v1/processrequest', [
                'BusinessShortCode' => $this->config('shortcode'),
                'Password' => $this->password($timestamp),
                'Timestamp' => $timestamp,
                'TransactionType' => config('mpesa.transaction_type'),
                'Amount' => $order->total_kes,
                'PartyA' => self::msisdn((string) $order->phone),
                'PartyB' => $this->config('shortcode'),
                'PhoneNumber' => self::msisdn((string) $order->phone),
                'CallBackURL' => $this->callbackUrl(),
                'AccountReference' => $order->reference,
                'TransactionDesc' => 'Order '.$order->reference,
            ]);
        } catch (Throwable $e) {
            Log::error('M-Pesa STK push failed to send', ['order' => $order->reference, 'error' => $e->getMessage()]);

            return PaymentResult::failed('M-Pesa is unavailable right now. Please try again shortly.');
        }

        $body = $response->json() ?? [];

        if ($response->successful() && ($body['ResponseCode'] ?? null) === '0' && ! empty($body['CheckoutRequestID'])) {
            return PaymentResult::pending($body['CheckoutRequestID'], $body['MerchantRequestID'] ?? null);
        }

        Log::warning('M-Pesa STK push rejected', ['order' => $order->reference, 'status' => $response->status(), 'body' => $body]);

        return PaymentResult::failed($body['CustomerMessage'] ?? $body['errorMessage'] ?? 'M-Pesa could not start the payment. Please try again.');
    }

    public function query(Order $order): PaymentResult
    {
        try {
            $timestamp = now('Africa/Nairobi')->format('YmdHis');

            $response = $this->http()->post('/mpesa/stkpushquery/v1/query', [
                'BusinessShortCode' => $this->config('shortcode'),
                'Password' => $this->password($timestamp),
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $order->checkout_request_id,
            ]);
        } catch (Throwable $e) {
            Log::warning('M-Pesa STK query failed', ['order' => $order->reference, 'error' => $e->getMessage()]);

            return PaymentResult::pending((string) $order->checkout_request_id);
        }

        $body = $response->json() ?? [];

        // Daraja answers with an error while the customer is still deciding: keep waiting.
        if (! $response->successful() || ! isset($body['ResultCode'])) {
            return PaymentResult::pending((string) $order->checkout_request_id);
        }

        return (string) $body['ResultCode'] === '0'
            ? PaymentResult::paid()
            : PaymentResult::failed($body['ResultDesc'] ?? 'The payment was not completed.');
    }

    /** Normalises 07xx / 01xx / +254… to the 2547xxxxxxxx form Daraja requires. */
    public static function msisdn(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return match (true) {
            str_starts_with($digits, '254') => $digits,
            str_starts_with($digits, '0') => '254'.substr($digits, 1),
            default => '254'.$digits,
        };
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withToken($this->accessToken())
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 300, throw: false);
    }

    private function accessToken(): string
    {
        return Cache::remember('mpesa.access_token.'.config('mpesa.env'), now()->addMinutes(50), function () {
            $response = Http::baseUrl($this->baseUrl())
                ->withBasicAuth($this->config('consumer_key'), $this->config('consumer_secret'))
                ->timeout(20)
                ->get('/oauth/v1/generate', ['grant_type' => 'client_credentials']);

            $token = $response->json('access_token');

            if (! $response->successful() || ! $token) {
                throw new RuntimeException('Could not get a Daraja access token (HTTP '.$response->status().').');
            }

            return $token;
        });
    }

    private function password(string $timestamp): string
    {
        return base64_encode($this->config('shortcode').$this->config('passkey').$timestamp);
    }

    private function callbackUrl(): string
    {
        $path = route('mpesa.callback', $this->config('callback_token'), false);
        $base = rtrim((string) (config('mpesa.callback_base') ?: config('app.url')), '/');

        return $base.$path;
    }

    private function baseUrl(): string
    {
        return config('mpesa.base_urls.'.config('mpesa.env'), config('mpesa.base_urls.sandbox'));
    }

    private function config(string $key): string
    {
        $value = config('mpesa.'.$key);

        if (! is_string($value) || $value === '') {
            throw new RuntimeException('M-Pesa is not configured: set MPESA_'.strtoupper($key).' in .env.');
        }

        return $value;
    }
}

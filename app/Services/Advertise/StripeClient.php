<?php

namespace App\Services\Advertise;

use App\Support\Advertise;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Minimal Stripe REST client for Checkout Sessions and webhook signature
 * verification. Uses Laravel's HTTP client so no extra package is required —
 * add STRIPE_KEY, STRIPE_SECRET and STRIPE_WEBHOOK_SECRET to .env.
 */
class StripeClient
{
    private const BASE_URL = 'https://api.stripe.com/v1';

    public function configured(): bool
    {
        return Advertise::stripeConfigured();
    }

    public function webhookConfigured(): bool
    {
        return Advertise::webhookConfigured();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCheckoutSession(array $payload): array
    {
        $response = $this->request()->asForm()->post(self::BASE_URL.'/checkout/sessions', $payload);

        if ($response->failed()) {
            Log::error('Stripe checkout session creation failed.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException((string) ($response->json('error.message') ?? 'Stripe checkout session could not be created.'));
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['url'])) {
            throw new RuntimeException('Stripe did not return a checkout URL.');
        }

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function retrieveCheckoutSession(string $sessionId): ?array
    {
        $response = $this->request()->get(self::BASE_URL.'/checkout/sessions/'.rawurlencode($sessionId));

        if ($response->failed()) {
            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    /**
     * Check the configured key against Stripe (lists one Checkout Session).
     * Returns the Stripe error message on failure, or null when the key works
     * and has Checkout Sessions read access.
     */
    public function testConnection(): ?string
    {
        $response = $this->request()->get(self::BASE_URL.'/checkout/sessions', ['limit' => 1]);

        if ($response->failed()) {
            return (string) ($response->json('error.message') ?? 'Stripe returned HTTP '.$response->status().'.');
        }

        return null;
    }

    /**
     * Verify a Stripe webhook signature header (`t=...,v1=...`) against the
     * raw request payload and the configured signing secret.
     */
    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = trim((string) config('services.stripe.webhook_secret'));

        if ($secret === '' || ! is_string($signatureHeader) || $signatureHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            $segments = explode('=', trim($part), 2);

            if (count($segments) !== 2) {
                continue;
            }

            [$key, $value] = $segments;

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs(time() - $timestamp) > 300) {
            return false;
        }

        $computed = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($computed, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function request(): PendingRequest
    {
        // Stripe authenticates API keys with HTTP Basic Auth: key as username,
        // empty password. This works for both sk_ and rk_ keys.
        return Http::withBasicAuth(trim((string) config('services.stripe.secret')), '')
            ->acceptJson()
            ->timeout(20);
    }
}

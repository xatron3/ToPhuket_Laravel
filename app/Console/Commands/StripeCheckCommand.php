<?php

namespace App\Console\Commands;

use App\Services\Advertise\StripeClient;
use App\Support\Advertise;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('advertise:stripe-check')]
#[Description('Verify the Stripe API keys, permissions and webhook secret')]
class StripeCheckCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(StripeClient $stripe): int
    {
        $secret = trim((string) config('services.stripe.secret'));
        $prefix = $secret !== '' ? substr($secret, 0, 3).'…' : '(empty)';

        $this->line('STRIPE_SECRET: '.($stripe->configured() ? "configured ({$prefix})" : "missing or invalid ({$prefix})"));
        $this->line('STRIPE_WEBHOOK_SECRET: '.($stripe->webhookConfigured() ? 'configured' : 'missing or placeholder'));

        if (! $stripe->configured()) {
            $this->error('Stripe API: skipped — add a secret key starting with sk_ or rk_ to .env and run php artisan config:clear.');

            return self::FAILURE;
        }

        $error = $stripe->testConnection();

        if ($error !== null) {
            $this->error('Stripe API: FAILED — '.$error);

            return self::FAILURE;
        }

        $this->info('Stripe API: OK — key is valid and can read Checkout Sessions.');

        if (! $stripe->webhookConfigured()) {
            $this->warn('Webhook secret is missing: checkout still works, but webhook events cannot be verified.');
        }

        return self::SUCCESS;
    }
}

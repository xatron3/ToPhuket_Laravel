<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first admin account from ADMIN_EMAIL / ADMIN_PASSWORD env vars.
 * No self-registration exists on the site; additional admins are created from
 * the admin area or with `php artisan admin:create`.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@tophuket.com')));
        $name = (string) env('ADMIN_NAME', 'ToPhuket Admin');
        $password = (string) env('ADMIN_PASSWORD', '');
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(20);
        }

        $existing = User::query()->firstWhere('email', $email);

        if ($existing) {
            $existing->forceFill(['is_admin' => true])->save();

            if (! $generated) {
                $existing->password = $password;
                $existing->name = $name;
                $existing->save();
            }

            $this->command?->info("Admin account already exists: {$email}");

            return;
        }

        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Admin account created: {$email}");

        if ($generated) {
            $this->command?->info("Generated password: {$password}");
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create
        {email : Email address used to sign in to /admin}
        {--name=ToPhuket Admin : Display name for the admin account}
        {--password= : Password to set (a secure password is generated when omitted)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create (or update) an admin account for the admin area';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }

        $password = $this->option('password');
        $password = is_string($password) && $password !== '' ? $password : Str::password(20);
        $generated = ! $this->option('password');

        $user = User::query()->firstWhere('email', $email);

        if ($user) {
            $user->forceFill([
                'name' => (string) $this->option('name') ?: $user->name,
                'is_admin' => true,
            ]);

            if (! $generated) {
                $user->password = Hash::make($password);
            } elseif (! $user->password) {
                $user->password = Hash::make($password);
            }

            $user->save();

            $this->info("Updated existing admin account: {$email}");
        } else {
            $user = new User;
            $user->forceFill([
                'name' => (string) $this->option('name') ?: 'ToPhuket Admin',
                'email' => $email,
                'password' => Hash::make($password),
                'is_admin' => true,
                'email_verified_at' => now(),
            ])->save();

            $this->info("Created admin account: {$email}");
        }

        $this->newLine();
        $this->line('  Email:    '.$email);
        $this->line('  Password: '.($generated && $user->wasRecentlyCreated ? $password : ($generated ? '(unchanged - pass --password to reset)' : $password)));
        $this->line('  Login:    '.route('admin.login'));
        $this->newLine();

        return self::SUCCESS;
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Recovery admin account for the site owner, who could sign in as an
     * author but not to /admin. Promotes the existing account (or creates it)
     * with a fresh password. Only the bcrypt hash is stored here.
     */
    private const EMAIL = 'xatron3@gmail.com';

    private const NAME = 'ToPhuket Admin';

    private const PASSWORD_HASH = '$2y$12$/g/FQxdhIzEOx48zV8rpBe.wkSANdacUJi0IkEpGQOOAYA.2OkZYa';

    /**
     * Promote or create the admin account and reset its password.
     */
    public function up(): void
    {
        $now = now();
        $existing = DB::table('users')->where('email', self::EMAIL)->first();

        if ($existing) {
            $update = [
                'is_admin' => true,
                'password' => self::PASSWORD_HASH,
                'remember_token' => null,
                'updated_at' => $now,
            ];

            if ($existing->email_verified_at === null) {
                $update['email_verified_at'] = $now;
            }

            DB::table('users')->where('id', $existing->id)->update($update);

            return;
        }

        DB::table('users')->insert([
            'name' => self::NAME,
            'email' => self::EMAIL,
            'password' => self::PASSWORD_HASH,
            'is_admin' => true,
            'is_author' => false,
            'registration_source' => 'admin',
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Rolling back must not lock the owner out again or delete an account
     * that carries author content, so the account is left in place.
     */
    public function down(): void
    {
        //
    }
};

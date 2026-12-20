<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public member accounts: Google-only accounts have no password, and the
     * admin panel tracks how and when each account signs in.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('registration_source', 32)->nullable()->after('password')->index();
            $table->unsignedInteger('login_count')->default(0)->after('registration_source');
            $table->timestamp('last_login_at')->nullable()->after('login_count');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->timestamp('last_seen_at')->nullable()->after('last_login_ip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['registration_source', 'login_count', 'last_login_at', 'last_login_ip', 'last_seen_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};

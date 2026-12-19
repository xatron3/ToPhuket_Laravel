<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public author profile details. Google's E-E-A-T guidance and the
     * ProfilePage structured data type expect transparent information about
     * who wrote the content: role, experience, expertise and verified profiles.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title')->nullable()->after('bio');
            $table->text('about')->nullable()->after('job_title');
            $table->string('location')->nullable()->after('about');
            $table->unsignedTinyInteger('years_experience')->nullable()->after('location');
            $table->json('expertise')->nullable()->after('years_experience');
            $table->json('languages')->nullable()->after('expertise');
            $table->json('social_links')->nullable()->after('languages');
            $table->boolean('is_author')->default(false)->after('is_admin')->index();
        });

        // Existing writers who already have content become public authors.
        $authorIds = DB::table('contents')
            ->whereNotNull('author_id')
            ->distinct()
            ->pluck('author_id');

        DB::table('users')
            ->whereIn('id', $authorIds)
            ->where('is_admin', false)
            ->update(['is_author' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'job_title',
                'about',
                'location',
                'years_experience',
                'expertise',
                'languages',
                'social_links',
                'is_author',
            ]);
        });
    }
};

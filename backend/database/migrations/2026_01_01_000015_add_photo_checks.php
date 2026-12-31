<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_photo_path')->nullable()->after('avatar_url'); // our own copy
            $table->string('verification', 20)->default('none')->index()->after('status');
            $table->timestamp('verified_at')->nullable()->after('verification');
        });
        Schema::table('profile_photos', function (Blueprint $table) {
            $table->json('photo_check')->nullable()->after('status'); // what the photo check said, see PhotoCheck
            $table->json('face_check')->nullable()->after('photo_check');
            $table->string('selfie_path')->nullable()->after('face_check'); // private, only while an admin has to look
        });

        // An admin has already looked at these people.
        DB::table('users')
            ->whereIn('id', DB::table('profile_photos')->where('status', 'approved')->select('user_id'))
            ->update(['verification' => 'approved', 'verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('profile_photos', fn (Blueprint $table) => $table->dropColumn(['photo_check', 'face_check', 'selfie_path']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['google_photo_path', 'verification', 'verified_at']));
    }
};

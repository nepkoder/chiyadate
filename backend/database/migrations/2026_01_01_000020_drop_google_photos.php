<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** People only have the photo they choose themselves. The copies of their Google pictures go too. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar_url', 'google_photo_path']));
        Storage::disk('public')->deleteDirectory('google');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_url', 512)->nullable()->after('google_id');
            $table->string('google_photo_path')->nullable()->after('avatar_url');
        });
    }
};

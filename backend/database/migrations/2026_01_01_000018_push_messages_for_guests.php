<?php

use App\Models\DeviceToken;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A phone without a person belongs to a guest, who has no account to keep the language in. */
    public function up(): void
    {
        Schema::table('device_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('locale', 5)->nullable()->after('platform');
        });
    }

    public function down(): void
    {
        DeviceToken::query()->whereNull('user_id')->delete();
        Schema::table('device_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->dropColumn('locale');
        });
    }
};

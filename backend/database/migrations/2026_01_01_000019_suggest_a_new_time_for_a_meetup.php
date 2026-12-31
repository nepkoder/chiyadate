<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The agreed time stays in starts_at until the other person agrees to the new one. */
    public function up(): void
    {
        Schema::table('meetups', function (Blueprint $table) {
            $table->dateTime('new_starts_at')->nullable()->after('starts_at');
            $table->foreignId('new_time_by')->nullable()->after('new_starts_at')->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('time_changes')->default(0)->after('new_time_by');
        });
    }

    public function down(): void
    {
        Schema::table('meetups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('new_time_by');
            $table->dropColumn(['new_starts_at', 'time_changes']);
        });
    }
};

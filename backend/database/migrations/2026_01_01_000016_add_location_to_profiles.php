<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Only when the person shares it. Two decimals are an area of about one kilometre, never an address. */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->decimal('latitude', 4, 2)->nullable();
            $table->decimal('longitude', 5, 2)->nullable();
            $table->timestamp('located_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn(['latitude', 'longitude', 'located_at']));
    }
};

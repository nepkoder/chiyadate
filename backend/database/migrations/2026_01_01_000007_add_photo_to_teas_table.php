<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teas', fn (Blueprint $table) => $table->string('photo_path')->nullable()->after('description_ne'));
    }

    public function down(): void
    {
        Schema::table('teas', fn (Blueprint $table) => $table->dropColumn('photo_path'));
    }
};

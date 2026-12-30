<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empty until an administrator saves a text; until then the files in resources/legal are shown.
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->string('key', 20)->primary();
            $table->text('body_en');
            $table->text('body_ne');
            $table->timestamps();
        });
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('terms_accepted_at')->nullable()->after('last_active_at'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('terms_accepted_at'));
        Schema::dropIfExists('legal_pages');
    }
};

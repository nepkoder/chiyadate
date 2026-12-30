<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Profiles no longer ask which languages someone speaks. The app's own English/Nepali switch is `users.locale`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('language_user');
        Schema::dropIfExists('languages');
    }

    public function down(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('name_ne', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('language_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'language_id']);
        });
    }
};

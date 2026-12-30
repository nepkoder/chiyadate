<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['areas', 'interests', 'languages'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->string('name_ne', 60)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        foreach (['teas', 'guff_topics'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->string('name_ne', 60)->nullable();
                $table->string('description', 160)->nullable();
                $table->string('description_ne', 160)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Public places suggested for meetups ("Chiya Spots").
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->foreignId('area_id')->constrained();
            $table->string('address', 160);
            $table->string('description', 500)->nullable();
            $table->string('opening_hours', 80)->nullable();
            $table->string('map_url')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'area_id']);
        });

        // Explore sections the administrator can hide, tease or open.
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 60);
            $table->string('description', 120);
            $table->string('status', 20)->default('hidden');
            $table->boolean('is_built')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['features', 'venues', 'guff_topics', 'teas', 'languages', 'interests', 'areas'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per person and hour (Nepal time): daily, weekly and monthly active people, and busy hours.
        Schema::create('app_visits', function (Blueprint $table) {
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['day', 'hour', 'user_id']);
        });

        // Every screen, step and action the app reports. Never what people type.
        Schema::create('app_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('session', 36);
            $table->string('name', 30);
            $table->string('screen', 30)->nullable();
            $table->string('detail', 80)->nullable();
            $table->dateTime('happened_at', 3);
            $table->index(['name', 'happened_at']);
            $table->index(['session', 'happened_at']);
            $table->index(['user_id', 'happened_at']);
            $table->index('happened_at');
        });

        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience', 80);
            $table->string('title', 60);
            $table->string('body', 180);
            $table->unsignedInteger('people');
            $table->timestamps();
        });

        Schema::table('meetup_feedback', fn (Blueprint $table) => $table->timestamp('checked_at')->nullable()->after('note'));
    }

    public function down(): void
    {
        Schema::table('meetup_feedback', fn (Blueprint $table) => $table->dropColumn('checked_at'));
        foreach (['broadcasts', 'app_events', 'app_visits'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};

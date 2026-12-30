<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();

            // Identity
            $table->date('birth_date');
            $table->string('gender', 20);
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bio', 300)->nullable();

            // Who I want to meet (kept apart from my own gender)
            $table->boolean('meet_men')->default(true);
            $table->boolean('meet_women')->default(true);
            $table->boolean('meet_others')->default(true);
            $table->unsignedTinyInteger('min_age')->default(18);
            $table->unsignedTinyInteger('max_age')->default(99);

            // Privacy
            $table->boolean('is_discoverable')->default(true);
            $table->boolean('allow_invitations')->default(true);
            $table->boolean('show_age')->default(true);

            // Chiya personality
            $table->foreignId('favourite_tea_id')->nullable()->constrained('teas')->nullOnDelete();
            $table->foreignId('second_tea_id')->nullable()->constrained('teas')->nullOnDelete();

            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['is_discoverable', 'gender', 'birth_date']);
        });

        Schema::create('user_purposes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 20);
            $table->primary(['user_id', 'purpose']);
            $table->index('purpose');
        });

        foreach (['interest', 'language', 'tea'] as $item) {
            Schema::create("{$item}_user", function (Blueprint $table) use ($item) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId("{$item}_id")->constrained()->cascadeOnDelete();
                $table->primary(['user_id', "{$item}_id"]);
            });
        }

        // A new photo waits for review while the approved one stays visible.
        Schema::create('profile_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('status', 20)->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['profile_photos', 'tea_user', 'language_user', 'interest_user', 'user_purposes', 'profiles'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};

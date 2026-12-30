<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            // Whose answer we are waiting for. Flips when someone suggests another time.
            $table->foreignId('awaiting_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('purpose', 20);
            $table->string('status', 20)->default('pending');
            $table->dateTime('starts_at');
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('venue_name', 120);
            $table->string('message', 200)->nullable();
            $table->dateTime('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'status', 'created_at']);
            $table->index(['sender_id', 'status', 'created_at']);
            $table->index(['status', 'expires_at']);
        });

        // Every time that was put on the table, in order.
        Schema::create('invitation_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proposed_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->timestamps();
        });

        Schema::create('meetups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('purpose', 20);
            $table->string('status', 20)->default('upcoming');
            $table->dateTime('starts_at');
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('venue_name', 120);
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 200)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('day_reminder_at')->nullable();
            $table->timestamp('hour_reminder_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
        });

        // A pivot rather than two columns, so group meetups fit later.
        Schema::create('meetup_user', function (Blueprint $table) {
            $table->foreignId('meetup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['meetup_id', 'user_id']);
        });

        Schema::create('meetup_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->boolean('felt_safe');
            $table->string('note', 300)->nullable();
            $table->timestamps();

            $table->unique(['meetup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['meetup_feedback', 'meetup_user', 'meetups', 'invitation_proposals', 'invitations'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};

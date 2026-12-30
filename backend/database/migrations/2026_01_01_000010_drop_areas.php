<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Meetups only happen at Chiya Spots, so people and places no longer need an area. Roll back to have areas again. */
return new class extends Migration
{
    public function up(): void
    {
        // A spot's address must still say which part of town it is in.
        foreach (DB::table('venues')->join('areas', 'areas.id', '=', 'venues.area_id')->get(['venues.id', 'address', 'areas.name as area']) as $venue) {
            if (! str_contains(mb_strtolower($venue->address), mb_strtolower($venue->area))) {
                DB::table('venues')->where('id', $venue->id)->update(['address' => mb_substr("{$venue->address}, {$venue->area}", 0, 160)]);
            }
        }

        Schema::table('venues', function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropIndex(['is_active', 'area_id']);
            $table->dropColumn('area_id');
            $table->index('is_active');
        });
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropColumn('area_id');
        });
        Schema::drop('areas');
    }

    public function down(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('name_ne', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('profiles', fn (Blueprint $table) => $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('venues', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->foreignId('area_id')->nullable()->constrained();
            $table->index(['is_active', 'area_id']);
        });
    }
};

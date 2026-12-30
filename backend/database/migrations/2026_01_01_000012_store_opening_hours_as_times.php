<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Real times instead of free text, so nobody can plan a meetup at a closed spot. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->time('opens_at')->nullable()->after('opening_hours');
            $table->time('closes_at')->nullable()->after('opens_at');
        });

        $time = '(\d{1,2}(?::\d{2})?\s*[ap]m)';
        foreach (DB::table('venues')->whereNotNull('opening_hours')->get(['id', 'opening_hours']) as $venue) {
            if (preg_match("/^\s*{$time}\s*(?:to|-|–)\s*{$time}\s*$/iu", $venue->opening_hours, $hours)) {
                DB::table('venues')->where('id', $venue->id)->update([
                    'opens_at' => Carbon::parse($hours[1])->format('H:i'), 'closes_at' => Carbon::parse($hours[2])->format('H:i'),
                ]);
            }
        }

        Schema::table('venues', fn (Blueprint $table) => $table->dropColumn('opening_hours'));
    }

    public function down(): void
    {
        Schema::table('venues', fn (Blueprint $table) => $table->string('opening_hours', 80)->nullable()->after('description'));
        DB::table('venues')->whereNotNull('opens_at')->update([
            'opening_hours' => DB::raw("concat(lower(date_format(opens_at, '%l:%i %p')), ' to ', lower(date_format(closes_at, '%l:%i %p')))"),
        ]);
        Schema::table('venues', fn (Blueprint $table) => $table->dropColumn(['opens_at', 'closes_at']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** "Give feedback" is gone, people use Contact us. Databases from before still have what was sent with it. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('support_messages', 'kind')) {
            return;
        }
        DB::table('support_messages')->where('kind', 'feedback')->delete();
        Schema::table('support_messages', fn (Blueprint $table) => $table->dropColumn(['kind', 'rating']));
    }
};

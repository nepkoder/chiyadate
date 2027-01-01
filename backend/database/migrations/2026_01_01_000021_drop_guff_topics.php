<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Guff topics are gone. Databases from before still have the table and its Explore section. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('guff_topics');
        DB::table('features')->where('key', 'guff_topics')->delete();
    }
};

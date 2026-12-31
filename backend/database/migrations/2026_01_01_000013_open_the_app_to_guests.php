<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** People can look around before they sign in: who they may see, and the path they take. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', fn (Blueprint $table) => $table->boolean('show_to_guests')->default(true)->after('is_discoverable'));

        // An event belongs to an account, to a guest, or to both once the guest signed in.
        Schema::table('app_events', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('guest', 32)->nullable()->after('user_id');
            $table->index(['guest', 'happened_at']);
        });
    }

    public function down(): void
    {
        DB::table('app_events')->whereNull('user_id')->delete();
        Schema::table('app_events', function (Blueprint $table) {
            $table->dropIndex(['guest', 'happened_at']);
            $table->dropColumn('guest');
            $table->foreignId('user_id')->nullable(false)->change();
        });
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn('show_to_guests'));
    }
};

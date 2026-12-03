<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * People added to a SecretMate take part right away: there is no invitation to accept, nor to be notified of, any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('secret_santa_participants')->where('status', '!=', 'accepted')->delete();
        DB::table('notifications')->where('type', 'secret-santa-invitation')->delete();

        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    public function down(): void
    {
        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->string('status')->default('accepted')->after('user_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The drawn person is revealed by spinning a slot machine, once: later visits show them straight away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->timestamp('revealed_at')->nullable()->after('receiver_id');
        });
    }

    public function down(): void
    {
        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->dropColumn('revealed_at');
        });
    }
};

<?php

use App\Support\SecretMateIcons;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('status');
        });

        $taken = [];
        foreach (DB::table('secret_santa_participants')->orderBy('id')->get(['id', 'secret_santa_id']) as $participant) {
            $icon = SecretMateIcons::pick($taken[$participant->secret_santa_id] ?? []);
            $taken[$participant->secret_santa_id][] = $icon;
            DB::table('secret_santa_participants')->where('id', $participant->id)->update(['icon' => $icon]);
        }
    }

    public function down(): void
    {
        Schema::table('secret_santa_participants', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};

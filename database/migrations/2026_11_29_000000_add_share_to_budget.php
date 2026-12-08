<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A gift paid for together: the budget only counts the user's equal share.
    public function up(): void
    {
        Schema::table('budget_gifts', function (Blueprint $table) {
            $table->unsignedTinyInteger('share_count')->default(1);
            $table->string('shared_with')->nullable();
        });

        foreach (['ideas', 'multiple_ideas'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedTinyInteger('budget_share_count')->default(1);
                $table->string('budget_shared_with')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('budget_gifts', function (Blueprint $table) {
            $table->dropColumn(['share_count', 'shared_with']);
        });

        foreach (['ideas', 'multiple_ideas'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['budget_share_count', 'budget_shared_with']);
            });
        }
    }
};

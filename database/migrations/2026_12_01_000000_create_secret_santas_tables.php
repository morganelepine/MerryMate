<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secret_santas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('budget', 8, 2)->nullable();
            $table->date('exchange_date')->nullable();
            $table->string('invite_code')->unique();
            $table->timestamp('drawn_at')->nullable();
            $table->timestamps();
        });

        Schema::create('secret_santa_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('secret_santa_id')->constrained('secret_santas')->cascadeOnDelete();
            // Nullable so that guests without an account can be added later.
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('invited');
            $table->foreignId('receiver_id')->nullable()->constrained('secret_santa_participants')->nullOnDelete();
            $table->timestamps();
            $table->unique(['secret_santa_id', 'user_id']);
        });

        Schema::create('secret_santa_participant_list', function (Blueprint $table) {
            $table->id();
            // MySQL caps identifiers at 64 characters: the generated foreign key name is longer.
            $table->foreignId('secret_santa_participant_id')
                ->constrained('secret_santa_participants', 'id', 'ss_participant_list_participant_fk')
                ->cascadeOnDelete();
            $table->foreignId('gift_list_id')->constrained('gift_lists')->cascadeOnDelete();
            $table->unique(['secret_santa_participant_id', 'gift_list_id'], 'secret_santa_participant_list_unique');
        });

        Schema::create('secret_santa_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('secret_santa_id')->constrained('secret_santas')->cascadeOnDelete();
            $table->foreignId('giver_id')->constrained('secret_santa_participants')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('secret_santa_participants')->cascadeOnDelete();
            $table->unique(['giver_id', 'receiver_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_santa_exclusions');
        Schema::dropIfExists('secret_santa_participant_list');
        Schema::dropIfExists('secret_santa_participants');
        Schema::dropIfExists('secret_santas');
    }
};

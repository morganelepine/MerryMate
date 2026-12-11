<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People invited by e-mail, until they join with their (possibly new) account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secret_santa_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('secret_santa_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('token', 64)->unique();
            $table->timestamps();

            $table->unique(['secret_santa_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_santa_invitations');
    }
};

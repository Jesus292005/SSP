<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invitaciones de staff (data-model.md, "invitaciones_staff"). El token nunca se guarda:
 * solo su huella SHA-256.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitaciones_staff', function (Blueprint $table) {
            $table->id();
            // Al cancelar la invitación se borra la cuenta, y sus invitaciones con ella.
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expira_en');
            $table->timestamp('usada_en')->nullable();
            $table->foreignId('enviada_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitaciones_staff');
    }
};

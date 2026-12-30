<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff asignado a cada evento (007, data-model.md). Borrar un borrador o cancelar una invitación
 * borra también sus asignaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evento_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['evento_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_staff');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suplencias (data-model.md, "suplencias"). Su estado se calcula con las fechas y no se guarda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suplencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('inicio');
            // Exclusivo: en el instante del fin la suplencia ya venció.
            $table->dateTime('fin');
            $table->foreignId('otorgada_por')->constrained('users')->restrictOnDelete();
            $table->dateTime('revocada_en')->nullable();
            $table->foreignId('revocada_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // rolEfectivo() busca en cada petición las suplencias de una persona que no han vencido.
            $table->index(['user_id', 'fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suplencias');
    }
};

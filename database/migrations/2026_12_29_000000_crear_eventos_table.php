<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eventos (docs/modelo-de-datos.md; 007, data-model.md). Las fechas las guardan las acciones con
 * now(), sin valores por defecto en la base (003, zona horaria).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->date('fecha');
            // Nulos solo en borrador: abrir inscripciones los exige.
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->string('lugar')->nullable();
            $table->text('tematica')->nullable();
            $table->text('que_llevar')->nullable();
            $table->unsignedInteger('cupo');
            // Valores de App\Enums\EstadoEvento.
            $table->string('estado', 30);
            $table->dateTime('inscripciones_abiertas_en')->nullable();
            $table->dateTime('comenzado_en')->nullable();
            $table->dateTime('finalizado_en')->nullable();
            $table->dateTime('cancelado_en')->nullable();
            $table->text('mensaje_cancelacion')->nullable();
            // Para los códigos QR de la 012. Se generan al crear el evento y nunca se muestran.
            $table->string('token_entrada', 64)->unique();
            $table->string('secreto_salida', 64);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['estado', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bitácora de auditoría: solo admite inserciones (sin updated_at).
 * Ver specs/001-base-del-proyecto/data-model.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rol_efectivo', 20)->nullable();
            $table->string('accion', 100)->index();
            $table->string('entidad_tipo', 100)->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->json('campos')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['entidad_tipo', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_auditoria');
    }
};

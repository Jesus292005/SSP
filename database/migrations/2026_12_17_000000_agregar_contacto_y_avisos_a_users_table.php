<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas de users que agrega la 002 (specs/002-acceso-y-cuentas/data-model.md).
 *
 * La contraseña pasa a admitir nulos porque la cuenta de la administradora se crea sin
 * contraseña y ella la crea con el correo de recuperación (research §11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telefono', 20)->nullable()->after('apellido_materno');
            $table->boolean('recibe_avisos')->default(true)->after('telefono');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        // No se inventan contraseñas para poder revertir: si alguna cuenta no tiene,
        // se detiene con un mensaje claro.
        if (DB::table('users')->whereNull('password')->exists()) {
            throw new RuntimeException('Hay cuentas sin contraseña; no se puede volver a exigir la columna password.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telefono', 'recibe_avisos']);
            $table->string('password')->nullable(false)->change();
        });
    }
};

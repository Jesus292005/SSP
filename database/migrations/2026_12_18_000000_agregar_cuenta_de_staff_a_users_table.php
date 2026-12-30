<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas de users que agrega la 003 (specs/003-staff-y-suplencias/data-model.md).
 *
 * Solo las usan las cuentas de staff; en la administradora y los padres quedan nulas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('estado_staff', 20)->nullable()->after('rol');
            $table->timestamp('activada_en')->nullable()->after('estado_staff');
            $table->string('metodo_activacion', 20)->nullable()->after('activada_en');
            $table->timestamp('desactivada_en')->nullable()->after('metodo_activacion');
        });

        // Las cuentas de staff que ya existían (modo demo) quedan activas, sin fecha de activación,
        // para que ninguna se quede sin estado (research §12).
        DB::table('users')->where('rol', 'staff')->update(['estado_staff' => 'activa']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['estado_staff', 'activada_en', 'metodo_activacion', 'desactivada_en']);
        });
    }
};

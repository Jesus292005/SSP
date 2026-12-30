<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Correo nuevo que falta verificar (002, FR-026a; issue #11). No es único a propósito: un correo
 * mal escrito no debe impedir que su dueño lo registre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('correo_pendiente')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('correo_pendiente');
        });
    }
};

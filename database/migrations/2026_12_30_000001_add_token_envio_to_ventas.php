<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Código único por envío de venta. La pantalla de ventas genera uno cada
 * vez que se abre; el servidor solo acepta cada código UNA vez (índice
 * único), así que un doble clic, un reintento o dos pestañas no pueden
 * registrar la misma venta dos veces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('token_envio', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropUnique(['token_envio']);
            $table->dropColumn('token_envio');
        });
    }
};

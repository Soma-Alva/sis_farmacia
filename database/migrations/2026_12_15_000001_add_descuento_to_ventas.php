<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Descuento manual a toda la venta (monto en C$).
 *
 * - ventas.descuento: lo rebajado a la venta completa.
 * - detalle_ventas.descuento: la parte del descuento que le toca a cada
 *   fila (prorrateada). detalle_ventas.subtotal pasa a ser lo REALMENTE
 *   cobrado por esa fila, así la suma del detalle siempre es igual al
 *   total de la venta y los reportes de ganancia no necesitan cambios.
 *   Precio de lista de la fila = subtotal + descuento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('descuento', 12, 4)->default(0);
            $table->string('motivo_descuento', 255)->nullable();
        });

        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->decimal('descuento', 12, 4)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->dropColumn('descuento');
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn(['descuento', 'motivo_descuento']);
        });
    }
};

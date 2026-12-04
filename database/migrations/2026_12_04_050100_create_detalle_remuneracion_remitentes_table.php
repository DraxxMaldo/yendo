<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_remuneracion_remitentes', function (Blueprint $table) {
            $table->id('id_detalle');
            $table->unsignedBigInteger('id_remuneracion');
            $table->unsignedBigInteger('id_encomienda');
            $table->unsignedBigInteger('id_transaccion_origen');
            $table->decimal('monto_remunerado', 10, 2);

            $table->foreign('id_remuneracion', 'fk_detalle_remuneracion_lote')
                ->references('id_remuneracion')
                ->on('remuneraciones_remitentes')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_encomienda', 'fk_detalle_remuneracion_encomienda')
                ->references('id_encomienda')
                ->on('encomiendas')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_transaccion_origen', 'fk_detalle_remuneracion_transaccion')
                ->references('id_transaccion')
                ->on('transacciones_paquetes')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            // Una encomienda y su transacción financiera solo pueden remunerarse una vez.
            $table->unique('id_encomienda', 'uq_detalle_remuneracion_encomienda');
            $table->unique('id_transaccion_origen', 'uq_detalle_remuneracion_transaccion');
            $table->index('id_remuneracion', 'idx_detalle_remuneracion_lote');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_remuneracion_remitentes');
    }
};

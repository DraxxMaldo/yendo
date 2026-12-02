<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_viaje_encomiendas', function (Blueprint $table) {
            // Los detalles históricos permanecen sin estado de recepción porque no hay datos confiables para completarlo.
            $table->string('estado_recepcion', 50)
                ->nullable()
                ->after('resultado_entrega');

            $table->dateTime('fecha_recepcion')
                ->nullable()
                ->after('estado_recepcion');

            $table->unsignedBigInteger('id_usuario_logistica_recepcion')
                ->nullable()
                ->after('fecha_recepcion');

            $table->text('observaciones_recepcion')
                ->nullable()
                ->after('id_usuario_logistica_recepcion');

            $table->foreign('id_usuario_logistica_recepcion', 'fk_detalle_viaje_logistica_receptor')
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_viaje_encomiendas', function (Blueprint $table) {
            $table->dropForeign('fk_detalle_viaje_logistica_receptor');

            $table->dropColumn([
                'estado_recepcion',
                'fecha_recepcion',
                'id_usuario_logistica_recepcion',
                'observaciones_recepcion',
            ]);
        });
    }
};

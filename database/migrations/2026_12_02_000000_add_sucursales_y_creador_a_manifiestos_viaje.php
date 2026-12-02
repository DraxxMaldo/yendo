<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            // Se dejan nullable para conservar los manifiestos históricos sin atribuirles datos inventados.
            $table->unsignedBigInteger('id_establecimiento_origen')
                ->nullable()
                ->after('id_usuario_repartidor');

            $table->unsignedBigInteger('id_establecimiento_destino')
                ->nullable()
                ->after('id_establecimiento_origen');

            $table->unsignedBigInteger('id_usuario_logistica_creador')
                ->nullable()
                ->after('id_establecimiento_destino');

            $table->foreign('id_establecimiento_origen', 'fk_manifiestos_viaje_sucursal_origen')
                ->references('id_establecimiento')
                ->on('establecimientos')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_establecimiento_destino', 'fk_manifiestos_viaje_sucursal_destino')
                ->references('id_establecimiento')
                ->on('establecimientos')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_usuario_logistica_creador', 'fk_manifiestos_viaje_logistica_creador')
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            $table->dropForeign('fk_manifiestos_viaje_sucursal_origen');
            $table->dropForeign('fk_manifiestos_viaje_sucursal_destino');
            $table->dropForeign('fk_manifiestos_viaje_logistica_creador');

            $table->dropColumn([
                'id_establecimiento_origen',
                'id_establecimiento_destino',
                'id_usuario_logistica_creador',
            ]);
        });
    }
};

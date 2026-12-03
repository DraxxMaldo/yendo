<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            // El usuario que creó el manifiesto puede ser distinto de quien confirma la salida.
            $table->unsignedBigInteger('id_usuario_logistica_despacho')
                ->nullable()
                ->after('id_usuario_logistica_creador');

            $table->foreign(
                'id_usuario_logistica_despacho',
                'fk_manifiestos_viaje_logistica_despacho'
            )
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            $table->dropForeign('fk_manifiestos_viaje_logistica_despacho');
            $table->dropColumn('id_usuario_logistica_despacho');
        });
    }
};

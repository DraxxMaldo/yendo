<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias_recepcion', function (Blueprint $table) {
            $table->bigIncrements('id_incidencia');
            $table->unsignedBigInteger('id_viaje');
            $table->unsignedBigInteger('id_encomienda')->nullable();
            $table->string('codigo_rastreo_reportado', 50);
            $table->string('tipo_incidencia', 50);
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('id_usuario_logistica_reporta');
            $table->dateTime('fecha_hora');

            $table->index(
                ['id_viaje', 'tipo_incidencia'],
                'idx_incidencias_recepcion_viaje_tipo'
            );

            $table->foreign('id_viaje', 'fk_incidencias_recepcion_viaje')
                ->references('id_viaje')
                ->on('manifiestos_viaje')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_encomienda', 'fk_incidencias_recepcion_encomienda')
                ->references('id_encomienda')
                ->on('encomiendas')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_usuario_logistica_reporta', 'fk_incidencias_recepcion_usuario')
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('incidencias_recepcion', function (Blueprint $table) {
            $table->dropForeign('fk_incidencias_recepcion_viaje');
            $table->dropForeign('fk_incidencias_recepcion_encomienda');
            $table->dropForeign('fk_incidencias_recepcion_usuario');
        });

        Schema::dropIfExists('incidencias_recepcion');
    }
};

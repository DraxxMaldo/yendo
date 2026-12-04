<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encomiendas', function (Blueprint $table) {
            $table->dateTime('fecha_devolucion_iniciada')
                ->nullable()
                ->after('id_usuario_entrega_destinatario');

            $table->unsignedBigInteger('id_usuario_devolucion_iniciada')
                ->nullable()
                ->after('fecha_devolucion_iniciada');

            $table->foreign(
                'id_usuario_devolucion_iniciada',
                'fk_encomiendas_usuario_devolucion_iniciada'
            )
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('encomiendas', function (Blueprint $table) {
            $table->dropForeign('fk_encomiendas_usuario_devolucion_iniciada');

            $table->dropColumn([
                'fecha_devolucion_iniciada',
                'id_usuario_devolucion_iniciada',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encomiendas', function (Blueprint $table) {
            $table->dateTime('fecha_entrega_remitente')
                ->nullable()
                ->after('id_usuario_entrega_destinatario');

            $table->unsignedBigInteger('id_usuario_entrega_remitente')
                ->nullable()
                ->after('fecha_entrega_remitente');

            $table->foreign(
                'id_usuario_entrega_remitente',
                'fk_encomiendas_usuario_entrega_remitente'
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
            $table->dropForeign('fk_encomiendas_usuario_entrega_remitente');

            $table->dropColumn([
                'fecha_entrega_remitente',
                'id_usuario_entrega_remitente',
            ]);
        });
    }
};

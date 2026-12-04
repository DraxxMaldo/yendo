<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remuneraciones_remitentes', function (Blueprint $table) {
            $table->id('id_remuneracion');
            $table->string('codigo_recibo', 40)->unique();
            $table->unsignedBigInteger('id_usuario_remitente');
            $table->unsignedBigInteger('id_usuario_cajero');
            $table->unsignedBigInteger('id_establecimiento');
            $table->dateTime('fecha_hora');
            $table->decimal('total_remunerado', 10, 2);
            $table->unsignedInteger('cantidad_encomiendas');
            $table->string('medio_pago', 20)->default('Efectivo');
            $table->string('estado_correo', 20)->default('Pendiente');
            $table->dateTime('fecha_envio_correo')->nullable();

            $table->foreign('id_usuario_remitente', 'fk_remuneraciones_remitente_usuario')
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_usuario_cajero', 'fk_remuneraciones_cajero_usuario')
                ->references('id_usuario')
                ->on('usuarios_credenciales')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_establecimiento', 'fk_remuneraciones_establecimiento')
                ->references('id_establecimiento')
                ->on('establecimientos')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->index(['id_usuario_remitente', 'fecha_hora'], 'idx_remuneraciones_remitente_fecha');
            $table->index(['id_establecimiento', 'fecha_hora'], 'idx_remuneraciones_sucursal_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remuneraciones_remitentes');
    }
};

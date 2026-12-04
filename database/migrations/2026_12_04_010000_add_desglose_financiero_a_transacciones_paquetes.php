<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transacciones_paquetes', function (Blueprint $table) {
            // NULL para conservar sin reinterpretación las transacciones históricas.
            $table->string('tipo_transaccion', 30)->nullable()->after('id_usuario_cajero');
            $table->decimal('tarifa_remitente', 10, 2)->nullable()->after('tipo_transaccion');
            $table->decimal('tarifa_destinatario', 10, 2)->nullable()->after('tarifa_remitente');
            $table->decimal('valor_contraentrega', 10, 2)->nullable()->after('tarifa_destinatario');
            $table->decimal('remuneracion_remitente', 10, 2)->nullable()->after('valor_contraentrega');
            $table->string('estado_remuneracion', 20)->nullable()->after('remuneracion_remitente');
            $table->decimal('comision_sucursal', 10, 2)->nullable()->after('estado_remuneracion');
            $table->unsignedBigInteger('id_establecimiento')->nullable()->after('comision_sucursal');

            $table->foreign('id_establecimiento', 'fk_transacciones_paquetes_establecimiento')
                ->references('id_establecimiento')
                ->on('establecimientos')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('transacciones_paquetes', function (Blueprint $table) {
            $table->dropForeign('fk_transacciones_paquetes_establecimiento');
            $table->dropColumn([
                'tipo_transaccion',
                'tarifa_remitente',
                'tarifa_destinatario',
                'valor_contraentrega',
                'remuneracion_remitente',
                'estado_remuneracion',
                'comision_sucursal',
                'id_establecimiento',
            ]);
        });
    }
};

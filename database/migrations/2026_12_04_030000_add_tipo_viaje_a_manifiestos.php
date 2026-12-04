<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            // Los manifiestos existentes se conservan como viajes normales.
            $table->string('tipo_viaje', 20)->default('Normal')->after('id_viaje');
        });
    }

    public function down(): void
    {
        Schema::table('manifiestos_viaje', function (Blueprint $table) {
            $table->dropColumn('tipo_viaje');
        });
    }
};

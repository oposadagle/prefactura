<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('novedades', function (Blueprint $table) {
            $table->string('estado')->default('Pendiente')->after('manifiesto');
            $table->text('liquidacion')->nullable()->after('estado')->comment('PDF de liquidacion codificado en base64');
            $table->timestamp('fecha_liquidacion')->nullable()->after('liquidacion');
        });
    }

    public function down(): void
    {
        Schema::table('novedades', function (Blueprint $table) {
            $table->dropColumn(['estado', 'liquidacion', 'fecha_liquidacion']);
        });
    }
};

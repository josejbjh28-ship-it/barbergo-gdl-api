<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('whatsapp_sesiones', function (Blueprint $table) {
        $table->id();
        $table->string('telefono')->index(); // Teléfono del cliente
        $table->foreignId('barberia_id')->nullable()->constrained('barberias')->onDelete('cascade');
        $table->string('paso')->default('inicio'); // inicio, menu, barbero, servicio, horario
        $table->json('datos_temporales')->nullable(); // Guardará {"barbero_id": 2, "servicio_id": 1} mientras agenda
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_sesiones');
    }
};

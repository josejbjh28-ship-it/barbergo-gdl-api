<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barberias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo_invitacion', 6)->unique();
            $table->enum('estado', ['activa', 'suspendida'])->default('activa');
            $table->date('fecha_vencimiento');
            $table->string('direccion')->nullable();
            $table->string('telefono', 25)->nullable();
            $table->text('horarios')->nullable();
            $table->text('redes')->nullable();
            $table->string('logo')->nullable();
            $table->string('color_primario', 10)->default('#09090b');
            $table->string('color_secundario', 10)->default('#DC2626');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barberias');
    }
};

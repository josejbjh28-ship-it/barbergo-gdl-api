<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Horario Semanal Recurrente (Lunes a Domingo) por Barbero
        Schema::create('barbero_horarios_semanales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barberia_id')->constrained('barberias')->cascadeOnDelete();
            $table->foreignId('barbero_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana'); // 0 = Domingo, 1 = Lunes, ..., 6 = Sábado
            $table->time('hora_inicio')->default('10:00:00');
            $table->time('hora_fin')->default('20:00:00');
            $table->boolean('es_laborable')->default(true); // true = trabaja, false = descansa
            $table->timestamps();

            $table->unique(['barbero_id', 'dia_semana']);
        });

        // 2. Excepciones o bloqueos específicos de fecha (días u horas que descansa o desactiva)
        Schema::create('barbero_bloqueos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barberia_id')->constrained('barberias')->cascadeOnDelete();
            $table->foreignId('barbero_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha');
            $table->time('hora_inicio')->nullable(); // null si descansa todo el día
            $table->time('hora_fin')->nullable();    // null si descansa todo el día
            $table->string('motivo')->nullable();    // Ej: Descanso médico, Vacaciones, Trámite
            $table->timestamps();

            $table->index(['barbero_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbero_bloqueos');
        Schema::dropIfExists('barbero_horarios_semanales');
    }
};

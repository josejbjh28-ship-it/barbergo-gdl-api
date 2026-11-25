<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('galerias_barberos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barberia_id')->constrained('barberias')->cascadeOnDelete();
            $table->foreignId('barbero_id')->constrained('users')->cascadeOnDelete();
            $table->string('archivo');
            $table->enum('tipo', ['imagen', 'video']);
            $table->timestamps();
            $table->index(['barberia_id', 'barbero_id']);
        });

        Schema::create('resenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barberia_id')->constrained('barberias')->cascadeOnDelete();
            $table->foreignId('cita_id')->unique()->constrained('citas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('barbero_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('calificacion');
            $table->text('comentario')->nullable();
            $table->timestamps();
            $table->index(['barberia_id', 'barbero_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resenas');
        Schema::dropIfExists('galerias_barberos');
    }
};

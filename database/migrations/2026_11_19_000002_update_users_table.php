<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->after('email');
            $table->enum('rol', ['dueno_software', 'superadmin', 'admin', 'cliente'])->default('cliente')->after('password');
            $table->foreignId('barberia_id')->nullable()->after('rol')->constrained('barberias')->nullOnDelete();
            $table->string('telefono', 25)->nullable()->after('barberia_id');
            $table->string('foto')->nullable()->after('telefono');
            $table->text('descripcion')->nullable()->after('foto');
            $table->index(['barberia_id', 'rol']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['barberia_id']);
            $table->dropIndex(['barberia_id', 'rol']);
            $table->dropColumn(['google_id', 'rol', 'barberia_id', 'telefono', 'foto', 'descripcion']);
        });
    }
};

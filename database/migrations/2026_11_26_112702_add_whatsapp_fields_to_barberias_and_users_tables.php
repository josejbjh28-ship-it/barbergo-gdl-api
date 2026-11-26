<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('barberias', function (Blueprint $table) {
            $table->string('whatsapp_instancia')->nullable()->after('telefono');
            $table->string('whatsapp_estado')->default('desconectado')->after('whatsapp_instancia'); // desconectado, conectando, conectado
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_instancia')->nullable()->after('telefono');
            $table->string('whatsapp_estado')->default('desconectado')->after('whatsapp_instancia');
        });
    }

    public function down(): void
    {
        Schema::table('barberias', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_instancia', 'whatsapp_estado']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_instancia', 'whatsapp_estado']);
        });
    }
};

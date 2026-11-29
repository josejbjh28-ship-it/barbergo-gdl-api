<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('servicios') && !Schema::hasColumn('servicios', 'imagen')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->string('imagen')->nullable()->after('duracion_minutos');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'imagen')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->dropColumn('imagen');
            });
        }
    }
};

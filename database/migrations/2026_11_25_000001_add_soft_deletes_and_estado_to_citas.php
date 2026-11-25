<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Soft deletes en catálogos y usuarios para no perder historial al dar de baja
        if (Schema::hasTable('servicios') && !Schema::hasColumn('servicios', 'deleted_at')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
                $table->boolean('activo')->default(true)->after('duracion_minutos');
            });
        }

        if (Schema::hasTable('productos') && !Schema::hasColumn('productos', 'deleted_at')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
                $table->boolean('activo')->default(true)->after('stock');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
            });
        }

        if (Schema::hasTable('citas') && !Schema::hasColumn('citas', 'deleted_at')) {
            Schema::table('citas', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
            });
        }

        if (Schema::hasTable('barberias') && !Schema::hasColumn('barberias', 'deleted_at')) {
            Schema::table('barberias', function (Blueprint $table) {
                $table->softDeletes()->after('updated_at');
            });
        }

        // 2. Expandir el enum de estados de citas para soportar 'en_proceso'
        try {
            DB::statement("ALTER TABLE citas MODIFY COLUMN estado ENUM('pendiente', 'confirmada', 'en_proceso', 'cancelada', 'completada') NOT NULL DEFAULT 'pendiente'");
        } catch (\Exception $e) {
            // Ignorar si el driver no soporta ALTER ENUM directo
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'deleted_at')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->dropSoftDeletes();
                $table->dropColumn('activo');
            });
        }

        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'deleted_at')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropSoftDeletes();
                $table->dropColumn('activo');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('citas') && Schema::hasColumn('citas', 'deleted_at')) {
            Schema::table('citas', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('barberias') && Schema::hasColumn('barberias', 'deleted_at')) {
            Schema::table('barberias', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'activo')) {
                    $table->boolean('activo')->default(true)->after('rol');
                }
                if (!Schema::hasColumn('users', 'foto_public_id')) {
                    $table->string('foto_public_id')->nullable()->after('foto');
                }
            });
        }

        if (Schema::hasTable('servicios')) {
            Schema::table('servicios', function (Blueprint $table) {
                if (!Schema::hasColumn('servicios', 'imagen_public_id')) {
                    $table->string('imagen_public_id')->nullable()->after('imagen');
                }
            });
        }

        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                if (!Schema::hasColumn('productos', 'imagen_public_id')) {
                    $table->string('imagen_public_id')->nullable()->after('imagen');
                }
            });
        }

        if (Schema::hasTable('galerias_barberos')) {
            Schema::table('galerias_barberos', function (Blueprint $table) {
                if (!Schema::hasColumn('galerias_barberos', 'public_id')) {
                    $table->string('public_id')->nullable()->after('archivo');
                }
            });
        }

        if (!Schema::hasTable('imagenes_externas')) {
            Schema::create('imagenes_externas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('barberia_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('entidad_tipo', 40)->default('general')->index();
                $table->unsignedBigInteger('entidad_id')->nullable()->index();
                $table->string('url', 500);
                $table->string('public_id', 255)->index();
                $table->string('proveedor', 40)->default('cloudinary');
                $table->string('formato', 20)->nullable();
                $table->unsignedInteger('bytes')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('cita_servicio')) {
            Schema::create('cita_servicio', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cita_id')->constrained('citas')->cascadeOnDelete();
                $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
                $table->decimal('precio', 10, 2)->default(0);
                $table->integer('duracion_minutos')->default(30);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cita_servicio');
        Schema::dropIfExists('imagenes_externas');

        if (Schema::hasTable('galerias_barberos') && Schema::hasColumn('galerias_barberos', 'public_id')) {
            Schema::table('galerias_barberos', fn (Blueprint $t) => $t->dropColumn('public_id'));
        }
        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'imagen_public_id')) {
            Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('imagen_public_id'));
        }
        if (Schema::hasTable('servicios') && Schema::hasColumn('servicios', 'imagen_public_id')) {
            Schema::table('servicios', fn (Blueprint $t) => $t->dropColumn('imagen_public_id'));
        }
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('users', 'foto_public_id')) $cols[] = 'foto_public_id';
                if (Schema::hasColumn('users', 'activo')) $cols[] = 'activo';
                if (!empty($cols)) $table->dropColumn($cols);
            });
        }
    }
};

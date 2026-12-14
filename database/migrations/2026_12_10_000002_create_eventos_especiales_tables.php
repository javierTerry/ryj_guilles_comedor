<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('eventos_especiales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 255);
            $table->string('descripcion', 500)->nullable();
            $table->date('fecha_inicio')->index();
            $table->date('fecha_fin')->index();
            $table->json('fechas_especificas')->nullable();
            $table->string('hora_apertura_reservas', 5)->default('08:00');
            $table->string('hora_cierre_reservas', 5)->default('20:00');
            $table->boolean('habilitado')->default(false);
            $table->enum('estatus', ['activo', 'cancelado'])->default('activo');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estatus', 'habilitado', 'fecha_inicio', 'fecha_fin'], 'eventos_esp_activos_rango_idx');
        });

        Schema::create('evento_especial_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_especial_id')->constrained('eventos_especiales')->cascadeOnDelete();
            $table->string('hora_inicio', 5);
            $table->string('hora_fin', 5);
            $table->string('etiqueta', 100)->nullable();
            $table->unsignedInteger('cupo')->default(100);
            $table->unsignedSmallInteger('orden')->default(1);
            $table->timestamps();
        });

        if (Schema::hasTable('reservaciones')) {
            Schema::table('reservaciones', function (Blueprint $table) {
                if (!Schema::hasColumn('reservaciones', 'evento_especial_id')) {
                    $table->foreignId('evento_especial_id')
                        ->nullable()
                        ->after('estatus')
                        ->constrained('eventos_especiales')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('reservaciones', 'evento_especial_horario_id')) {
                    $table->foreignId('evento_especial_horario_id')
                        ->nullable()
                        ->after('evento_especial_id')
                        ->constrained('evento_especial_horarios')
                        ->nullOnDelete();
                }
            });
        }

        // Registrar submenú "Eventos Especiales" bajo "Configuración" para Super Admin y Admin
        if (Schema::hasTable('menus') && Schema::hasTable('roles') && Schema::hasTable('menu_role')) {
            $now = now();
            $configMenuId = DB::table('menus')
                ->whereNull('parent_id')
                ->whereIn('title', ['Configuración', 'Configuracion', 'Gestión de Menús y Roles'])
                ->value('id');

            if (!$configMenuId) {
                $maxRootOrder = (int) DB::table('menus')->whereNull('parent_id')->max('order');
                $configMenuId = DB::table('menus')->insertGetId([
                    'title' => 'Configuración',
                    'route_name' => null,
                    'icon' => 'cog',
                    'parent_id' => null,
                    'order' => $maxRootOrder + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $existingSub = DB::table('menus')->where('route_name', 'eventos-especiales.index')->first();
            if ($existingSub) {
                $submenuId = $existingSub->id;
                DB::table('menus')->where('id', $submenuId)->update([
                    'title' => 'Eventos Especiales',
                    'parent_id' => $configMenuId,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            } else {
                $maxSubOrder = (int) DB::table('menus')->where('parent_id', $configMenuId)->max('order');
                $submenuId = DB::table('menus')->insertGetId([
                    'title' => 'Eventos Especiales',
                    'route_name' => 'eventos-especiales.index',
                    'icon' => 'sparkles',
                    'parent_id' => $configMenuId,
                    'order' => $maxSubOrder + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $roleIds = DB::table('roles')
                ->whereIn('id', [1, 2])
                ->orWhereIn('slug', ['super-admin', 'super_admin', 'admin'])
                ->pluck('id')
                ->unique();

            foreach ([$configMenuId, $submenuId] as $mId) {
                foreach ($roleIds as $rId) {
                    $exists = DB::table('menu_role')
                        ->where('menu_id', $mId)
                        ->where('role_id', $rId)
                        ->exists();

                    if (!$exists) {
                        DB::table('menu_role')->insert([
                            'menu_id' => $mId,
                            'role_id' => $rId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            $submenuId = DB::table('menus')->where('route_name', 'eventos-especiales.index')->value('id');
            if ($submenuId) {
                if (Schema::hasTable('menu_role')) {
                    DB::table('menu_role')->where('menu_id', $submenuId)->delete();
                }
                DB::table('menus')->where('id', $submenuId)->delete();
            }
        }

        if (Schema::hasTable('reservaciones')) {
            Schema::table('reservaciones', function (Blueprint $table) {
                if (Schema::hasColumn('reservaciones', 'evento_especial_horario_id')) {
                    $table->dropConstrainedForeignId('evento_especial_horario_id');
                }
                if (Schema::hasColumn('reservaciones', 'evento_especial_id')) {
                    $table->dropConstrainedForeignId('evento_especial_id');
                }
            });
        }

        Schema::dropIfExists('evento_especial_horarios');
        Schema::dropIfExists('eventos_especiales');
    }
};


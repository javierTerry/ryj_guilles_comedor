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
        Schema::create('dias_inhabiles', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_inicio')->index();
            $table->date('fecha_fin')->index();
            $table->enum('tipo', ['festivo', 'cierre', 'suspension', 'sin_servicio'])->default('festivo');
            $table->string('motivo', 255);
            $table->enum('estatus', ['activo', 'cancelado'])->default('activo');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estatus', 'fecha_inicio', 'fecha_fin'], 'dias_inhabiles_activos_rango_idx');
        });

        // Registrar el menú "Días Inhábiles" para Super Admin y Admin
        if (Schema::hasTable('menus') && Schema::hasTable('roles') && Schema::hasTable('menu_role')) {
            $now = now();
            $menuId = DB::table('menus')->where('route_name', 'dias-inhabiles.index')->value('id');

            if (!$menuId) {
                $maxOrder = (int) DB::table('menus')->whereNull('parent_id')->max('order');
                $menuId = DB::table('menus')->insertGetId([
                    'title' => 'Días Inhábiles',
                    'route_name' => 'dias-inhabiles.index',
                    'icon' => 'calendar',
                    'parent_id' => null,
                    'order' => $maxOrder + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $roleIds = DB::table('roles')
                ->whereIn('id', [1, 2])
                ->orWhereIn('slug', ['super-admin', 'super_admin', 'admin'])
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                $exists = DB::table('menu_role')
                    ->where('menu_id', $menuId)
                    ->where('role_id', $roleId)
                    ->exists();

                if (!$exists) {
                    DB::table('menu_role')->insert([
                        'menu_id' => $menuId,
                        'role_id' => $roleId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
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
            $menuId = DB::table('menus')->where('route_name', 'dias-inhabiles.index')->value('id');
            if ($menuId) {
                if (Schema::hasTable('menu_role')) {
                    DB::table('menu_role')->where('menu_id', $menuId)->delete();
                }
                DB::table('menus')->where('id', $menuId)->delete();
            }
        }

        Schema::dropIfExists('dias_inhabiles');
    }
};


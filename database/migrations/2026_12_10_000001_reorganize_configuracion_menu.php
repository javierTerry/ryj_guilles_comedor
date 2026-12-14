<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('menus') || !Schema::hasTable('roles') || !Schema::hasTable('menu_role')) {
            return;
        }

        $now = now();

        // 1. Localizar menú existente "Gestión de Menús y Roles" (o similar) para renombrarlo a "Configuración", o crearlo
        $configMenu = DB::table('menus')
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->whereIn('title', [
                    'Gestión de Menús y Roles',
                    'Gestión de Roles y Menús',
                    'Gestion de Menus y Roles',
                    'Configuración',
                    'Configuracion',
                ])->orWhere('route_name', 'admin.menu-roles.index');
            })
            ->first();

        if ($configMenu) {
            $configMenuId = $configMenu->id;
            DB::table('menus')->where('id', $configMenuId)->update([
                'title' => 'Configuración',
                'route_name' => null,
                'parent_id' => null,
                'icon' => $configMenu->icon ?: 'cog',
                'is_active' => true,
                'updated_at' => $now,
            ]);
        } else {
            $maxOrder = (int) DB::table('menus')->whereNull('parent_id')->max('order');
            $configMenuId = DB::table('menus')->insertGetId([
                'title' => 'Configuración',
                'route_name' => null,
                'icon' => 'cog',
                'parent_id' => null,
                'order' => $maxOrder + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Roles objetivo
        $superAdminIds = DB::table('roles')
            ->where('id', 1)
            ->orWhereIn('slug', ['super-admin', 'super_admin'])
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        $adminAndSuperIds = DB::table('roles')
            ->whereIn('id', [1, 2])
            ->orWhereIn('slug', ['super-admin', 'super_admin', 'admin'])
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        // Asignar Super Admin y Admin al menú padre "Configuración"
        $this->attachRolesToMenu($configMenuId, $adminAndSuperIds, $now);

        // 2. Submenú 1: Visibilidad de Menús (admin.menu-roles.menus) -> Solo Super Admin por defecto
        $visibilidadId = $this->upsertSubmenu(
            parentId: $configMenuId,
            routeName: 'admin.menu-roles.menus',
            defaultTitle: 'Visibilidad de Menús',
            order: 1,
            now: $now
        );
        $this->attachRolesToMenu($visibilidadId, $superAdminIds, $now);

        // 3. Submenú 2: Asignación de Roles (admin.menu-roles.users) -> Solo Super Admin por defecto
        $usuariosRolesId = $this->upsertSubmenu(
            parentId: $configMenuId,
            routeName: 'admin.menu-roles.users',
            defaultTitle: 'Asignación de Roles',
            order: 2,
            now: $now
        );
        $this->attachRolesToMenu($usuariosRolesId, $superAdminIds, $now);

        // 4. Submenú 3: Días Inhábiles (dias-inhabiles.index) -> Super Admin y Admin
        $diasInhabiles = DB::table('menus')->where('route_name', 'dias-inhabiles.index')->first();
        if ($diasInhabiles) {
            $diasInhabilesId = $diasInhabiles->id;
            DB::table('menus')->where('id', $diasInhabilesId)->update([
                'title' => 'Días Inhábiles',
                'parent_id' => $configMenuId,
                'order' => 3,
                'is_active' => true,
                'updated_at' => $now,
            ]);
        } else {
            $diasInhabilesId = DB::table('menus')->insertGetId([
                'title' => 'Días Inhábiles',
                'route_name' => 'dias-inhabiles.index',
                'icon' => 'calendar',
                'parent_id' => $configMenuId,
                'order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $this->attachRolesToMenu($diasInhabilesId, $adminAndSuperIds, $now);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('menus')) {
            return;
        }

        $now = now();
        $configMenu = DB::table('menus')
            ->whereNull('parent_id')
            ->where('title', 'Configuración')
            ->first();

        if ($configMenu) {
            DB::table('menus')->where('id', $configMenu->id)->update([
                'title' => 'Gestión de Menús y Roles',
                'updated_at' => $now,
            ]);
        }

        $maxOrder = (int) DB::table('menus')->whereNull('parent_id')->max('order');
        DB::table('menus')->where('route_name', 'dias-inhabiles.index')->update([
            'parent_id' => null,
            'order' => $maxOrder + 1,
            'updated_at' => $now,
        ]);
    }

    /**
     * Crea o reubica un submenú bajo el menú padre indicado conservando su título existente si ya estaba registrado.
     */
    private function upsertSubmenu(int $parentId, string $routeName, string $defaultTitle, int $order, mixed $now): int
    {
        $existing = DB::table('menus')->where('route_name', $routeName)->first();

        if ($existing) {
            DB::table('menus')->where('id', $existing->id)->update([
                'parent_id' => $parentId,
                'order' => $order,
                'is_active' => true,
                'updated_at' => $now,
            ]);

            return (int) $existing->id;
        }

        return (int) DB::table('menus')->insertGetId([
            'title' => $defaultTitle,
            'route_name' => $routeName,
            'icon' => null,
            'parent_id' => $parentId,
            'order' => $order,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Vincula los roles indicados con un menú sin duplicar registros en menu_role.
     *
     * @param array<int, int> $roleIds
     */
    private function attachRolesToMenu(int $menuId, array $roleIds, mixed $now): void
    {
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
};


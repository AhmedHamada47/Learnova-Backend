<?php

namespace Database\Seeders\tenant;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /*////////////////////////////////////////
         * /////Wildcard Permission structure////
         * /////////////////////////////////////
         *  [name] => [module],[action],[id],
         *  [guard_name] => web
         * */

        //seed permissions
        $permissionsGroups = config('tenant-permissions-roles.permissions');
        //replace each , with a dot
        $permissionsGroups = array_map(function ($group) {
            return array_map(function ($permission) {
                $permission['name'] = str_replace(',', '.', $permission['name']);
                return $permission;
            }, $group);
        }, $permissionsGroups);

        foreach ($permissionsGroups as $group) {
            foreach ($group as $permission) {
                //check if permission already exists in the database if not create it
                $permission = \Spatie\Permission\Models\Permission::firstOrCreate(
                    ['name' => $permission['name']],
                    ['guard_name' => $permission['guard_name']]
                );
            }
        }
        //seed roles
        $roles = config('tenant-permissions-roles.roles');
        //replace each , with a dot in the name and the permissions
        $roles = array_map(function ($role) {
            $role['permissions'] = array_map(function ($permission) {
                return str_replace(',', '.', $permission);
            }, $role['permissions']);
            return $role;
        }, $roles);

        foreach ($roles as $roleName => $roleValue) {
            $role= Role::create(['name' => $roleName, 'guard_name' => $roleValue['guard_name']]);
            foreach ($roleValue['permissions'] as $permission) {
                $role->givePermissionTo($permission);
            }
        }

        //assign roles to main user
        $user = \App\Models\User::first(1);
        $user->assignRole('super-admin');
    }
}

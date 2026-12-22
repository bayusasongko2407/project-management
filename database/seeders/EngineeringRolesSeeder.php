<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
final class EngineeringRolesSeeder extends Seeder
{
    public function run(): void {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $spec = json_decode(file_get_contents(base_path('spec/permissions.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($spec['roles'] as $name) {
            $role = Role::findOrCreate($name,'web');
            $grants = [];
            foreach ($spec['grants'] as $permission=>$roles) {
                if (in_array($name,$roles,true)) $grants[] = Permission::findOrCreate($permission,'web');
            }
            $role->syncPermissions($grants);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions
        // Core features
        $permissions = [
            'view_reports',
            'export_reports',
            'manage_farm_settings',
            'manage_staff',
            'assign_roles',
            'manage_permissions',
            
            // Livestock Module
            'view_livestock',
            'create_livestock',
            'edit_livestock',
            'delete_livestock',
            
            // Poultry Module
            'view_poultry',
            'create_poultry',
            'edit_poultry',
            'delete_poultry',
            
            // Crop Module
            'view_crop',
            'create_crop',
            'edit_crop',
            'delete_crop',
            
            // Financials
            'view_financial_records',
            'manage_financial_records',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 2. Create Roles and Assign Permissions
        
        // Super Admin gets everything via Gate rule, but we can also just create the role
        $roleSuperAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        // Farm Owner gets everything
        $roleFarmOwner = Role::firstOrCreate(['name' => 'Farm Owner']);
        $roleFarmOwner->givePermissionTo(Permission::all());

        // Manager gets most things but not necessarily assign roles or manage farm settings
        $roleManager = Role::firstOrCreate(['name' => 'Manager']);
        $roleManager->givePermissionTo([
            'view_reports', 'export_reports', 'manage_staff',
            'view_livestock', 'create_livestock', 'edit_livestock',
            'view_poultry', 'create_poultry', 'edit_poultry',
            'view_crop', 'create_crop', 'edit_crop',
            'view_financial_records', 'manage_financial_records'
        ]);

        // Supervisor manages daily things
        $roleSupervisor = Role::firstOrCreate(['name' => 'Supervisor']);
        $roleSupervisor->givePermissionTo([
            'view_reports',
            'view_livestock', 'create_livestock', 'edit_livestock',
            'view_poultry', 'create_poultry', 'edit_poultry',
            'view_crop', 'create_crop', 'edit_crop'
        ]);

        // Worker can only view features
        $roleWorker = Role::firstOrCreate(['name' => 'Worker']);
        $roleWorker->givePermissionTo([
            'view_livestock', 'view_poultry', 'view_crop'
        ]);
    }
}

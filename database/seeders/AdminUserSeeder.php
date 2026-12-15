<?php

namespace Database\Seeders;

use App\Models\Core\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('services.superadmin.email');
        $password = config('services.superadmin.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set SUPERADMIN_EMAIL and SUPERADMIN_PASSWORD in the deployment environment.');
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => config('services.superadmin.first_name', 'Super'),
                'last_name' => config('services.superadmin.last_name', 'Admin'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
            ],
        );

        $user->syncRoles(['Super Admin']);
    }
}

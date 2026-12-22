<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => RoleName::Admin->value,
                'display_name' => RoleName::Admin->displayName(),
                'description' => 'Akses penuh untuk mengelola pengguna, master data, notifikasi, dan konfigurasi.',
            ],
            [
                'name' => RoleName::User->value,
                'display_name' => RoleName::User->displayName(),
                'description' => 'Pengguna standar aplikasi mobile dan web.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                [
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                ],
            );
        }
    }
}

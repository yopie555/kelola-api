<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@kelola.test'],
            [
                'name' => 'Admin Kelola',
                'password' => Hash::make('password'),
                'phone' => '081234567890',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $admin->syncRoles([RoleName::Admin]);

        $user = User::updateOrCreate(
            ['email' => 'user@kelola.test'],
            [
                'name' => 'Pengguna Kelola',
                'password' => Hash::make('password'),
                'phone' => '081298765432',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $user->syncRoles([RoleName::User]);

        $this->call([
            SampleDataSeeder::class,
        ]);
    }
}

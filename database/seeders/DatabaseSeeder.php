<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GeoSeeder::class,
            RolePermissionSeeder::class,
            TicketCategorySeeder::class,
            AccountsSeeder::class,
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@mkodex.com'],
            [
                'name' => 'Mkodex Super Admin',
                'phone' => '01700000000',
                'password' => 'password',
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole('Super Admin');
    }
}

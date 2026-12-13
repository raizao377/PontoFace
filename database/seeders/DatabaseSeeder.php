<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $administrator = User::query()->firstOrCreate(
            ['email' => 'admin@pontogeo.test'],
            [
                'name' => 'Administrador',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'email_verified_at' => now(),
            ],
        );

        if (! $administrator->wasRecentlyCreated) {
            $this->command?->info('Administrator user already exists: admin@pontogeo.test');
        }
    }
}

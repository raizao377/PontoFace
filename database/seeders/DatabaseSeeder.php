<?php

namespace Database\Seeders;

use App\Models\Empresa;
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

        $empresa = Empresa::query()->firstOrCreate(['name' => 'PontoGeo Demo']);

        $administrator = User::query()->firstOrCreate(
            ['email' => 'admin@pontogeo.test'],
            [
                'name' => 'Administrador',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ],
        );

        if ($administrator->empresa_id === null) {
            $administrator->forceFill(['empresa_id' => $empresa->id])->save();
        }

        $collaborator = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'role' => User::ROLE_EMPLOYEE,
                'email_verified_at' => now(),
            ],
        );

        if ($collaborator->empresa_id === null) {
            $collaborator->forceFill(['empresa_id' => $empresa->id])->save();
        }

        if (! $administrator->wasRecentlyCreated) {
            $this->command?->info('Administrator user already exists: admin@pontogeo.test');
        }
    }
}

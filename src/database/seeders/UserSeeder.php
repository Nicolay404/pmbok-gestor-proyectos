<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Pmbok2026!';

    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Ana Morales (PMO)',
                'email' => 'pmo@pmbok.local',
                'role' => UserRole::Superadmin->value,
            ],
            [
                'name' => 'Carlos Mendoza',
                'email' => 'gerente1@pmbok.local',
                'role' => UserRole::Manager->value,
            ],
            [
                'name' => 'Lucía Herrera',
                'email' => 'gerente2@pmbok.local',
                'role' => UserRole::Manager->value,
            ],
            [
                'name' => 'Diego Paredes',
                'email' => 'gerente3@pmbok.local',
                'role' => UserRole::Manager->value,
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => self::DEMO_PASSWORD,
                    'role' => $account['role'],
                    'active' => true,
                ],
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEKAR_ADMIN_PASSWORD');

        if (empty($password)) {
            throw new RuntimeException(
                'SEKAR_ADMIN_PASSWORD belum diatur di file .env'
            );
        }

        User::updateOrCreate(
            ['email' => env('SEKAR_ADMIN_EMAIL', 'admin@bhamada.ac.id')],
            [
                'name' => env('SEKAR_ADMIN_NAME', 'Administrator SEKAR'),
                'password' => Hash::make($password),
                'is_active' => true,
            ]
        );
    }
}

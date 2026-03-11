<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $name = (string) env('ADMIN_NAME', 'Administrador BIS');
        $email = (string) env('ADMIN_EMAIL', 'admin@app.local');
        $password = (string) env('ADMIN_PASSWORD', 'ChangeMe123!');

        User::query()->updateOrCreate(
            ['email' => mb_strtolower(trim($email), 'UTF-8')],
            [
                'name' => trim($name) !== '' ? trim($name) : 'Administrador BIS',
                'password' => Hash::make($password),
                'is_active' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
                'email_verified_at' => now(),
            ]
        );
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@mettacity.com');
        $password = env('ADMIN_PASSWORD');

        if (!$password) {
            if (app()->environment('local', 'testing')) {
                $password = Str::random(24);
                $this->command?->warn("ADMIN_PASSWORD not set. Generated local password: {$password}");
            } else {
                $this->command?->warn('ADMIN_PASSWORD not set. Skipping AdminUserSeeder.');
                return;
            }
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => Hash::make($password),
                'is_admin' => true,
                'is_super_admin' => false,
            ]
        );

        $this->command?->info("Admin account seeded for {$email}.");
    }
}
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'superadmin@mettacity.com');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (!$password) {
            if (app()->environment('local', 'testing')) {
                $password = Str::random(24);
                $this->command?->warn("SUPER_ADMIN_PASSWORD not set. Generated local password: {$password}");
            } else {
                $this->command?->warn('SUPER_ADMIN_PASSWORD not set. Skipping SuperAdminSeeder.');
                return;
            }
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'password' => Hash::make($password),
                'is_admin' => true,
                'is_super_admin' => true,
            ]
        );

        $this->command?->info("Super admin account seeded for {$email}.");
    }
}
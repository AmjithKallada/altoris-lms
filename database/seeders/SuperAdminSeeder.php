<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL', app()->isLocal() ? 'superadmin@demo.test' : null);
        $password = env('SUPERADMIN_PASSWORD', app()->isLocal() ? 'password' : null);
        $name = env('SUPERADMIN_NAME', 'Platform Owner');

        if (!$email || !$password || strlen($password) < 8) {
            throw new RuntimeException('Set SUPERADMIN_EMAIL and SUPERADMIN_PASSWORD (at least 8 characters).');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'role' => 'superadmin', 'school_id' => null, 'password' => $password]
        );

        if ($user->role !== 'superadmin') {
            throw new RuntimeException('This email already belongs to a non-superadmin account.');
        }
    }
}

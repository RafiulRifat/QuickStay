<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        $password = env('QUICKSTAY_DEMO_ADMIN_PASSWORD');
        if (is_string($password) && strlen($password) >= 16) {
            User::firstOrCreate(['email' => 'desk@example.test'], [
                'name' => 'Demo Desk',
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@digitallibrary.com'],
            [
                'full_name' => 'Admin User',
                'name' => 'Admin',
                'password' => Hash::make('password123'),
                'phone' => '09000000000',
                'role' => 'admin',
                'status' => 'active',
            ]
        );
    }
}

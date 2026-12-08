<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class MemberUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'member@digitallibrary.com'],
            [
                'full_name' => 'Member User',
                'name' => 'Member',
                'password' => Hash::make('password123'),
                'phone' => '09000000001',
                'role' => 'member',
                'status' => 'active',
            ]
        );
    }
}

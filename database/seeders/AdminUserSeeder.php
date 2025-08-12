<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin1',
            'email' => 'simopanel@gmail.com',
            'password' => Hash::make('admin1122'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }
}
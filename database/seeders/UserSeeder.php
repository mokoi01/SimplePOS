<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'username' => 'Mokoi',
                'email' => 'admin@simplepos.test',
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'username' => 'Rifqi Muhammad',
                'email' => 'manager@simplepos.test',
                'password' => 'password123',
                'role' => User::ROLE_MANAGER,
            ],
            [
                'username' => 'Kenzo Ferdinan',
                'email' => 'kasir@simplepos.test',
                'password' => 'kasir123',
                'role' => User::ROLE_CASHIER,
            ],
        ];

        foreach ($users as $item) {
            $exists = User::where('username', $item['username'])
                ->orWhere('email', $item['email'])
                ->exists();

            if (!$exists) {
                User::create($item);
            }
        }
    }
}
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'username' => 'Rifqi Muhammad',
                'email' => 'manager@simplepos.test',
                'password' => 'manager123',
                'role' => User::ROLE_ADMIN,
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
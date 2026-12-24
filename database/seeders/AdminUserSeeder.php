<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create([
            'first_name' => 'Admin',
            'last_name' => 'Admin',
            'email' => 'admin@yahoo.com',
            'password' => bcrypt('admin'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        $user->customer()->create([
            'phone_number' => '0700000001',
            'status' => 'active',
        ]);
    }
}

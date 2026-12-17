<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (config('seeding.staff') as $role => $credentials) {
            if (blank($credentials['email']) || blank($credentials['password'])) {
                continue;
            }

            User::firstOrCreate(['email' => $credentials['email']], [
                'name' => $credentials['name'],
                'username' => $role,
                'role' => $role,
                'password' => $credentials['password'],
                'is_active' => true,
            ]);
        }
    }
}

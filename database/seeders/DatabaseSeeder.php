<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Default admin user
        $adminEmail = 'admin@gmail.com';
        $admin = User::where('email', $adminEmail)->first();

        if (! $admin) {
            User::create([
                'name' => 'Admin',
                'email' => $adminEmail,
                'role' => 'admin',
                'password' => Hash::make('Admin@123'),
            ]);
        } else {
            $admin->update([
                'role' => 'admin',
                'password' => Hash::make('Admin@123'),
            ]);
        }

        // Optional test user
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'role' => 'user', 'password' => Hash::make('Test@123')]
        );
    }
}

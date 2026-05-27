<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Creates a default admin user for initial setup.
     */
    public function run(): void
    {
        // Default Admin User
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Administrator',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
            ]
        );

        // Default Test User
        User::firstOrCreate(
            ['username' => 'testuser'],
            [
                'name'     => 'Test User',
                'password' => Hash::make('user123'),
                'role'     => 'user',
            ]
        );

        $this->command->info('✅ Default users seeded:');
        $this->command->info('   Admin   → username: admin    | password: admin123');
        $this->command->info('   User    → username: testuser | password: user123');
        $this->command->warn('⚠️  IMPORTANT: Change these passwords in production!');
    }
}

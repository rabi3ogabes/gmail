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
        // Single admin account. Credentials come from the environment so no
        // real password is committed. Override ADMIN_EMAIL / ADMIN_PASSWORD
        // in .env before seeding in any shared environment.
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@mailhub.test')],
            [
                'name' => env('ADMIN_NAME', 'MailHub Admin'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'email_verified_at' => now(),
            ],
        );
    }
}

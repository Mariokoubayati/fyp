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
        $this->call(CourseSeeder::class);

        // The test account has a public password, so it never exists on a real server.
        if (app()->isProduction()) {
            return;
        }

        User::factory()->create([
            'name' => 'Test User',
            'email' => '202300000@ua.edu.lb',
        ]);
    }
}

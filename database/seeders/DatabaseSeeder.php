<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Three fictional demo accounts, one for each role.
        // The factory gives each one the password "password" and a verified email.
        User::factory()->create([
            'name' => 'Aina Author',
            'email' => 'author@example.com',
            'role' => User::ROLE_AUTHOR,
        ]);

        User::factory()->create([
            'name' => 'Tariq Team Lead',
            'email' => 'teamlead@example.com',
            'role' => User::ROLE_TEAM_LEAD,
        ]);

        User::factory()->create([
            'name' => 'Farah Finance',
            'email' => 'finance@example.com',
            'role' => User::ROLE_FINANCE,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class EndUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'enduser@example.com'],
            ['name' => 'Dummy End User', 'password' => 'password', 'role' => Role::EndUser],
        );
    }
}
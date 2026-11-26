<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(['email' => 'yhndevside@gmail.com'], [
            'name' => 'Yohan Chayan',
            'password' => Hash::make('yhndev0YHN'),
            'email_verified_at' => now(),
        ]);

        // The owner: the one account the editor opens for — on an account that already exists too,
        // which is how production's owner became the admin. Never mass-assignable.
        $user->forceFill(['role' => Role::ADMIN])->save();
    }
}

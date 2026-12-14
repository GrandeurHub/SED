<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the starter accounts. CHANGE THESE PASSWORDS after the first login.
     */
    public function run(): void
    {
        $accounts = [
            ['first_name' => 'SED', 'last_name' => 'Super Administrator', 'email' => 'superadmin@sed.local', 'role' => User::ROLE_SUPER_ADMIN],
            ['first_name' => 'SED', 'last_name' => 'Administrator', 'email' => 'admin@sed.local', 'role' => User::ROLE_ADMIN],
            ['first_name' => 'SED', 'last_name' => 'User', 'email' => 'user@sed.local', 'role' => User::ROLE_USER],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'first_name' => $account['first_name'],
                    'last_name' => $account['last_name'],
                    'role' => $account['role'],
                    'password' => 'ChangeMe123!',
                ],
            );
        }
    }
}

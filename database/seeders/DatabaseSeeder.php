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
            ['name' => 'SED Super Administrator', 'email' => 'superadmin@sed.local', 'role' => User::ROLE_SUPER_ADMIN],
            ['name' => 'SED Administrator', 'email' => 'admin@sed.local', 'role' => User::ROLE_ADMIN],
            ['name' => 'SED User', 'email' => 'user@sed.local', 'role' => User::ROLE_USER],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'role' => $account['role'], 'password' => 'ChangeMe123!'],
            );
        }
    }
}

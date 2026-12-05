<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the fixed team admin accounts.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Konstantin',
                'email' => 'konstantin@htl-os.local',
                'password' => env('ADMIN_KONSTANTIN_PASSWORD', 'htl-os-admin'),
            ],
            [
                'name' => 'Anna',
                'email' => 'anna@htl-os.local',
                'password' => env('ADMIN_ANNA_PASSWORD', 'htl-os-design'),
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}

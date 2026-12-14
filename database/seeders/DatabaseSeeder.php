<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the employer's super admin account from .env:
     *   PORTAL_ADMIN_NAME, PORTAL_ADMIN_EMAIL, PORTAL_ADMIN_PASSWORD
     * Safe to run more than once.
     */
    public function run(): void
    {
        $email = env('PORTAL_ADMIN_EMAIL', 'admin@teeproperties.test');

        User::firstOrCreate(['email' => $email], [
            'name' => env('PORTAL_ADMIN_NAME', 'TEE Administrator'),
            'password' => env('PORTAL_ADMIN_PASSWORD', 'ChangeMe123!'),
            'role' => 'super_admin',
            'job_title' => 'Managing Director',
            'is_active' => true,
            'must_change_password' => ! env('PORTAL_ADMIN_PASSWORD'),
            'email_verified_at' => now(),
        ]);

        if (env('PORTAL_DEMO_DATA')) {
            $this->call(DemoSeeder::class);
        }
    }
}

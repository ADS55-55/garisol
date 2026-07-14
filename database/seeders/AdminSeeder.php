<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::withoutEvents(function () {
            return User::updateOrCreate(
                ['email' => 'admin@garrisol.in'],
                [
                    'name' => 'Garrisol Admin',
                    'password' => Hash::make('admin123'),
                    'user_type' => UserType::ADMIN,
                    'employee_code' => 'GAR-EMP-0001',
                    'phone' => '9000000001',
                    'territory' => 'Tamil Nadu',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        });

        $admin->syncRoles(['ADMIN']);
    }
}

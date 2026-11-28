<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'superadmin@pharmasys.id'],
            [
                'company_id' => 1,
                'branch_id' => 1,
                'role_id' => 1,
                'name' => 'Super Admin PharmaSys',
                'password' => Hash::make('12345678'),
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
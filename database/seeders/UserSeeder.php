<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('PharmaSys@2026');

        // 1. Akun Super Admin Global (Bisa akses & pindah semua cabang)
        DB::table('users')->updateOrInsert(
            ['email' => 'superadmin@pharmasys.id'],
            [
                'company_id' => null,
                'branch_id'  => null,
                'role_id'    => 1,
                'name'       => 'Ariq (Super Admin)',
                'phone'      => '081200000001',
                'password'   => $defaultPassword,
                'is_active'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 2. Akun Admin K24 Tanah Mas (Cabang 1)
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@k24tanahmas.id'],
            [
                'company_id' => 1,
                'branch_id'  => 1,
                'role_id'    => 1,
                'name'       => 'Admin K24 Tanah Mas',
                'phone'      => '081200000002',
                'password'   => $defaultPassword,
                'is_active'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 3. Akun Admin K24 Simpang Kades (Cabang 2)
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@k24simpangkades.id'],
            [
                'company_id' => 2,
                'branch_id'  => 2,
                'role_id'    => 1,
                'name'       => 'Admin K24 Simpang Kades',
                'phone'      => '081200000003',
                'password'   => $defaultPassword,
                'is_active'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}

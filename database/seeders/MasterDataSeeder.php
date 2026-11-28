<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Companies
        DB::table('companies')->updateOrInsert(['id' => 1], ['company_name' => 'PT K24 Tanah Mas', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('companies')->updateOrInsert(['id' => 2], ['company_name' => 'PT K24 Simpang Kades', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        // 2. Branches
        DB::table('branches')->updateOrInsert(['id' => 1], ['company_id' => 1, 'branch_code' => 'K24-TM', 'branch_name' => 'Apotek K24 Tanah Mas', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('branches')->updateOrInsert(['id' => 2], ['company_id' => 2, 'branch_code' => 'K24-SK', 'branch_name' => 'Apotek K24 Simpang Kades', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        // 3. Roles
        $roles = [
            ['id' => 1, 'role_code' => 'SUPER_ADMIN', 'role_name' => 'Super Admin / Owner'],
            ['id' => 2, 'role_code' => 'APOTEKER', 'role_name' => 'Apoteker Penanggung Jawab'],
            ['id' => 3, 'role_code' => 'KASIR', 'role_name' => 'Kasir / Tenaga Teknis Kefarmasian'],
            ['id' => 4, 'role_code' => 'PURCHASING', 'role_name' => 'Staff Purchasing & Gudang'],
        ];
        foreach ($roles as $r) {
            DB::table('roles')->updateOrInsert(['id' => $r['id']], array_merge($r, ['is_active' => 1, 'created_at' => now(), 'updated_at' => now()]));
        }

        // 4. Subscription Plans
        $plans = [
            ['id' => 1, 'plan_code' => 'STARTER', 'plan_name' => 'Starter', 'price' => 250000, 'description' => 'Operasional dasar apotek & inventori FEFO.'],
            ['id' => 2, 'plan_code' => 'PRO', 'plan_name' => 'Professional', 'price' => 500000, 'description' => 'Komparasi harga supplier, target sales & notifikasi.'],
            ['id' => 3, 'plan_code' => 'ENTERPRISE', 'plan_name' => 'Enterprise', 'price' => 950000, 'description' => 'Akses penuh seluruh 12 modul & analitik multi-cabang.'],
        ];
        foreach ($plans as $p) {
            DB::table('subscription_plans')->updateOrInsert(['id' => $p['id']], array_merge($p, ['is_active' => 1, 'created_at' => now(), 'updated_at' => now()]));
        }
    }
}

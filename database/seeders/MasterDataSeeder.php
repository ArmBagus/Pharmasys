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
            ['id' => 1, 'plan_code' => 'BASIC', 'plan_name' => 'Basic', 'price' => 500000, 'description' => 'Operasional dasar apotek, stok FEFO & kasir POS.'],
            ['id' => 2, 'plan_code' => 'PRO', 'plan_name' => 'Professional', 'price' => 1500000, 'description' => 'Monitoring kedaluwarsa, komparasi harga supplier & notifikasi.'],
            ['id' => 3, 'plan_code' => 'ENTERPRISE', 'plan_name' => 'Enterprise', 'price' => 3000000, 'description' => 'Akses penuh seluruh 12 modul, insentif & OWD Quick Access.'],
        ];
        foreach ($plans as $p) {
            DB::table('subscription_plans')->updateOrInsert(['id' => $p['id']], array_merge($p, ['is_active' => 1, 'created_at' => now(), 'updated_at' => now()]));
        }

        // 5. Branch Subscriptions
        foreach ([1, 2] as $branchId) {
            DB::table('branch_subscriptions')->updateOrInsert(
                ['branch_id' => $branchId],
                ['subscription_plan_id' => 3, 'status' => 'active', 'started_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // 6. Features (12 Fitur Toggle)
        $features = [
            ['id' => 1, 'feature_key' => 'core_operations', 'feature_name' => 'Core Operations & Auth', 'description' => 'Autentikasi, Dashboard & Manajemen Pengguna'],
            ['id' => 2, 'feature_key' => 'product_catalog', 'feature_name' => 'Product Management', 'description' => 'Master katalog obat & satuan konversi'],
            ['id' => 3, 'feature_key' => 'inventory_fefo', 'feature_name' => 'Inventory FEFO & Stock Ledger', 'description' => 'Manajemen stok batch FEFO & kartu stok'],
            ['id' => 4, 'feature_key' => 'supplier_management', 'feature_name' => 'Supplier Management', 'description' => 'Database PBF / supplier apotek'],
            ['id' => 5, 'feature_key' => 'supplier_price_comparison', 'feature_name' => 'Supplier Price Comparison', 'description' => 'Komparasi harga supplier & alert selisih 40%'],
            ['id' => 6, 'feature_key' => 'purchasing_management', 'feature_name' => 'Purchasing Management', 'description' => 'Input faktur pembelian & penerimaan barang'],
            ['id' => 7, 'feature_key' => 'expiry_monitoring', 'feature_name' => 'Expiry Date Management', 'description' => 'Pemantauan obat mendekati kedaluwarsa'],
            ['id' => 8, 'feature_key' => 'pos_sales', 'feature_name' => 'Sales Management (POS)', 'description' => 'Kasir penjualan apotek & potong stok FEFO'],
            ['id' => 9, 'feature_key' => 'sales_targets', 'feature_name' => 'Sales Target Management', 'description' => 'Target penjualan cabang & staf'],
            ['id' => 10, 'feature_key' => 'incentives', 'feature_name' => 'Incentive Management', 'description' => 'Perhitungan bonus & insentif pencapaian target'],
            ['id' => 11, 'feature_key' => 'notification_center', 'feature_name' => 'Notification Center', 'description' => 'Pusat notifikasi stok & kedaluwarsa'],
            ['id' => 12, 'feature_key' => 'owd_quick_access', 'feature_name' => 'OWD Quick Access', 'description' => 'Akses cepat obat wajib apotek / fast-moving'],
        ];
        // Fitur default per paket
        $starterFeatureIds = [1, 2, 3, 4, 6, 7, 8]; // Operasional dasar, katalog, FEFO, supplier, purchasing, exp, POS
        $proFeatureIds     = [1, 2, 3, 4, 5, 6, 7, 8, 9, 11]; // + Komparasi harga, target sales, notifikasi

        // Fitur default per paket
        $basicFeatureIds = [1, 2, 3, 4, 6, 8]; // Core, Produk, FEFO, Supplier, Pembelian, POS
        $proFeatureIds   = [1, 2, 3, 4, 5, 6, 7, 8, 9, 11]; // + Komparasi harga, Kedaluwarsa, Target sales, Notifikasi

        foreach ($features as $f) {
            DB::table('features')->updateOrInsert(
                ['id' => $f['id']],
                array_merge($f, ['is_active' => 1, 'created_at' => now(), 'updated_at' => now()])
            );

            // Plan 1: Basic
            DB::table('plan_features')->updateOrInsert(
                ['subscription_plan_id' => 1, 'feature_id' => $f['id']],
                ['is_enabled' => in_array($f['id'], $basicFeatureIds) ? 1 : 0, 'created_at' => now(), 'updated_at' => now()]
            );

            // Plan 2: Professional
            DB::table('plan_features')->updateOrInsert(
                ['subscription_plan_id' => 2, 'feature_id' => $f['id']],
                ['is_enabled' => in_array($f['id'], $proFeatureIds) ? 1 : 0, 'created_at' => now(), 'updated_at' => now()]
            );

            // Plan 3: Enterprise (Semua 12 fitur aktif)
            DB::table('plan_features')->updateOrInsert(
                ['subscription_plan_id' => 3, 'feature_id' => $f['id']],
                ['is_enabled' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // 7. Default Categories untuk setiap perusahaan
        $defaultCategories = [
            ['category_code' => 'CAT-OTC', 'category_name' => 'Obat Bebas (OTC)', 'description' => 'Obat yang dapat dibeli bebas tanpa resep dokter'],
            ['category_code' => 'CAT-KRS', 'category_name' => 'Obat Keras', 'description' => 'Obat wajib dengan resep dokter'],
            ['category_code' => 'CAT-ABT', 'category_name' => 'Antibiotik', 'description' => 'Obat anti-infeksi bakteri'],
            ['category_code' => 'CAT-VIT', 'category_name' => 'Vitamin & Suplemen', 'description' => 'Multivitamin dan suplemen kesehatan'],
            ['category_code' => 'CAT-ALK', 'category_name' => 'Alat Kesehatan', 'description' => 'Masker, perban, termometer, dan alat medis habis pakai'],
        ];

        foreach ([1, 2] as $companyId) {
            foreach ($defaultCategories as $cat) {
                DB::table('categories')->updateOrInsert(
                    ['company_id' => $companyId, 'category_code' => $cat['category_code']],
                    [
                        'category_name' => $cat['category_name'],
                        'description'   => $cat['description'],
                        'is_active'     => 1,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]
                );
            }
        }
    }
}

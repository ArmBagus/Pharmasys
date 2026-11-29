<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Kembalikan penanda is_owd pada products
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_owd')->default(false)->after('minimum_stock');
            $table->index(['company_id', 'is_core_product', 'is_active'], 'products_core_active_idx');
        });

        // 2. Tambahkan traceability PO & indeks FEFO/H-90 pada product_batches
        Schema::table('product_batches', function (Blueprint $table) {
            $table->foreignId('purchase_order_item_id')
                ->nullable()
                ->after('product_id')
                ->constrained('purchase_order_items')
                ->nullOnDelete();
            $table->index(['branch_id', 'product_id', 'expiry_date', 'quantity_remaining'], 'batches_fefo_idx');
            $table->index(['branch_id', 'expiry_date'], 'batches_expiry_idx');
        });

        // 3. Kembalikan tabel supplier_price_histories untuk audit tren harga PBF
        Schema::create('supplier_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_product_id')->constrained('supplier_products')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->decimal('old_price', 15, 2)->default(0);
            $table->decimal('new_price', 15, 2);
            $table->decimal('diff_pct', 8, 2)->default(0);
            $table->boolean('is_flagged')->default(false);
            $table->timestamps();
        });

        // 4. Dukungan OWD, diskon header & persentase selisih harga 40% pada Purchasing
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('receipt_type', 20)->default('regular')->after('supplier_id'); // regular | owd
            $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal');
            $table->index(['branch_id', 'receipt_type', 'po_date'], 'po_branch_type_date_idx');
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->decimal('price_variance_pct', 8, 2)->default(0)->after('subtotal');
        });

        // 5. Pajak & riwayat pembatalan (void) pada Sales
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('tax_amount', 15, 2)->default(0)->after('discount_amount');
            $table->string('cancel_reason', 255)->nullable()->after('status');
            $table->foreignId('cancelled_by')->nullable()->after('cancel_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->index(['branch_id', 'created_at', 'status'], 'sales_branch_date_status_idx');
        });

        // 6. Dukungan insentif tetap (fixed) maupun persentase pada sales_targets
        Schema::table('sales_targets', function (Blueprint $table) {
            $table->string('bonus_type', 20)->default('percentage')->after('achieved_amount'); // percentage | fixed
            $table->decimal('fixed_bonus_amount', 15, 2)->default(0)->after('bonus_pct');
        });
    }

    public function down(): void
    {
        Schema::table('sales_targets', fn (Blueprint $table) => $table->dropColumn(['bonus_type', 'fixed_bonus_amount']));
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('sales_branch_date_status_idx');
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn(['tax_amount', 'cancel_reason', 'cancelled_by', 'cancelled_at']);
        });
        Schema::table('purchase_order_items', fn (Blueprint $table) => $table->dropColumn('price_variance_pct'));
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex('po_branch_type_date_idx');
            $table->dropColumn(['receipt_type', 'discount_amount']);
        });
        Schema::dropIfExists('supplier_price_histories');
        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropIndex('batches_fefo_idx');
            $table->dropIndex('batches_expiry_idx');
            $table->dropForeign(['purchase_order_item_id']);
            $table->dropColumn('purchase_order_item_id');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_core_active_idx');
            $table->dropColumn('is_owd');
        });
    }
};
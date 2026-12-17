<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema PRD bagian 6. Tambahan di luar PRD ditandai komentar: units,
 * stock_transfer_items, document_sequences, dan beberapa kolom pendukung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('code', 20)->unique();
            $t->text('address')->nullable();
            $t->string('phone', 50)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->enum('role', ['owner', 'admin_kantor', 'kepala_gudang', 'sales'])->default('sales');
            $t->boolean('is_active')->default(true);
            $t->boolean('must_change_password')->default(false);
            $t->dateTime('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('user_id')->nullable()->unique()->constrained();
            $t->string('name');
            $t->string('position', 100);
            $t->string('phone', 50)->nullable();
            $t->decimal('commission_rate', 5, 2)->default(1);
            $t->boolean('is_active')->default(true);
            $t->date('joined_at')->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->string('phone', 50)->nullable();
            $t->text('address')->nullable();
            $t->unsignedInteger('payment_term_days')->default(0);
            $t->decimal('credit_limit', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('phone', 50)->nullable();
            $t->text('address')->nullable();
            $t->unsignedInteger('payment_term_days')->default(30);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Tambahan: daftar satuan yang bisa dikelola dari menu Kategori & satuan
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('name', 20)->unique();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('name');
            $t->string('brand')->nullable();
            $t->string('base_unit', 20);
            $t->decimal('min_stock', 15, 2)->default(0);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('sku')->unique();
            $t->string('barcode')->nullable();
            $t->decimal('thickness', 8, 2)->nullable();
            $t->string('size', 50)->nullable();
            $t->string('unit', 20);
            $t->decimal('last_cost_price', 15, 2)->default(0);
            $t->decimal('average_cost_price', 15, 2)->default(0);
            $t->decimal('selling_price', 15, 2)->default(0);
            $t->decimal('target_margin_percent', 5, 2)->default(15);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty_on_hand', 15, 2)->default(0);
            $t->decimal('qty_reserved', 15, 2)->default(0);
            $t->dateTime('last_movement_at')->nullable();
            $t->timestamps();
            $t->unique(['branch_id', 'variant_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->enum('type', ['in', 'out', 'adjustment', 'transfer_in', 'transfer_out', 'return']);
            $t->decimal('qty', 15, 2);
            $t->decimal('unit_cost', 15, 2)->default(0);
            $t->string('reference_type', 30);
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->dateTime('occurred_at');
            $t->timestamps();
            $t->index(['branch_id', 'variant_id', 'occurred_at']);
            $t->index(['type', 'occurred_at']);
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->string('po_number')->unique();
            $t->date('order_date');
            $t->date('received_date')->nullable();
            $t->unsignedInteger('payment_term_days')->default(30); // tambahan: termin yang disepakati di pesanan ini
            $t->enum('status', ['draft', 'dikirim', 'diterima_sebagian', 'diterima', 'dibatalkan']);
            $t->decimal('subtotal', 15, 2);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('tax', 15, 2)->default(0);
            $t->decimal('total', 15, 2);
            $t->text('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->index(['branch_id', 'order_date']);
        });

        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 15, 2);
            $t->decimal('received_qty', 15, 2)->default(0); // tambahan: penerimaan bertahap
            $t->decimal('cost_price', 15, 2);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });

        Schema::create('supplier_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('cost_price', 15, 2);
            $t->date('effective_date');
            $t->foreignId('source_purchase_id')->nullable()->constrained('purchase_orders');
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['supplier_id', 'variant_id']);
        });

        Schema::create('supplier_payables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_order_id')->unique()->constrained();
            $t->string('payable_number')->unique();
            $t->decimal('total_amount', 15, 2);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->date('due_date');
            $t->enum('status', ['unpaid', 'partial', 'paid']);
            $t->timestamps();
        });

        Schema::create('payable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_payable_id')->constrained();
            $t->dateTime('payment_date');
            $t->decimal('amount', 15, 2);
            $t->enum('method', ['cash', 'transfer']);
            $t->string('reference_number')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('sales_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('customer_id')->constrained();
            $t->string('invoice_number')->unique();
            $t->dateTime('invoice_date');
            $t->date('due_date');
            $t->foreignId('salesperson_employee_id')->nullable()->constrained('employees');
            $t->decimal('subtotal', 15, 2);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('tax', 15, 2)->default(0);
            $t->decimal('total', 15, 2);
            $t->decimal('total_cost', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->enum('status', ['draft', 'terkirim', 'sebagian_dibayar', 'lunas', 'batal']);
            $t->text('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->index(['branch_id', 'invoice_date']);
            $t->index(['status', 'due_date']);
        });

        Schema::create('sales_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 15, 2);
            $t->decimal('unit_price', 15, 2);
            $t->decimal('cost_price_snapshot', 15, 2)->default(0);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });

        Schema::create('receivable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_invoice_id')->constrained();
            $t->dateTime('payment_date');
            $t->decimal('amount', 15, 2);
            $t->enum('method', ['cash', 'transfer']);
            $t->string('reference_number')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('delivery_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('sales_invoice_id')->unique()->constrained();
            $t->string('delivery_number')->unique();
            $t->date('delivery_date');
            $t->string('recipient_name');
            $t->text('address');
            $t->string('driver_name');
            $t->string('vehicle_number', 30);
            $t->enum('status', ['draft', 'dikirim', 'diterima']);
            $t->unsignedInteger('printed_count')->default(0);
            $t->text('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('delivery_note_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_note_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 15, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('commission_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('sales_invoice_id')->constrained();
            $t->decimal('sale_amount', 15, 2);
            $t->decimal('commission_rate', 5, 2);
            $t->decimal('commission_amount', 15, 2);
            $t->string('period', 7)->index();
            $t->enum('status', ['pending', 'approved', 'paid'])->default('pending');
            $t->dateTime('approved_at')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('category', 50);
            $t->string('description');
            $t->decimal('amount', 15, 2);
            $t->date('expense_date');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_branch_id')->constrained('branches');
            $t->foreignId('to_branch_id')->constrained('branches');
            $t->string('transfer_number')->unique();
            $t->date('transfer_date');
            $t->enum('status', ['draft', 'dikirim', 'diterima']);
            $t->text('note')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        // Tambahan: transfer draft belum punya pergerakan stok, jadi rinciannya disimpan di sini
        Schema::create('stock_transfer_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 15, 2);
            $t->timestamps();
        });

        // Tambahan: nomor urut dokumen per jenis, cabang, dan tahun
        Schema::create('document_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);
            $t->foreignId('branch_id')->constrained();
            $t->unsignedSmallInteger('year');
            $t->unsignedInteger('last')->default(0);
            $t->timestamps();
            $t->unique(['type', 'branch_id', 'year']);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key');
            $t->longText('value')->nullable();
            $t->string('group', 50)->default('umum');
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->timestamps();
            $t->unique(['key', 'branch_id']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action', 50);
            $t->string('subject_type', 50)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('subject_label')->nullable(); // tambahan: nama objek saat kejadian
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['action', 'created_at']);
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'settings', 'document_sequences', 'stock_transfer_items', 'stock_transfers', 'expenses', 'commission_records', 'delivery_note_items', 'delivery_notes', 'receivable_payments', 'sales_invoice_items', 'sales_invoices', 'payable_payments', 'supplier_payables', 'supplier_prices', 'purchase_order_items', 'purchase_orders', 'stock_movements', 'stocks', 'product_variants', 'products', 'units', 'categories', 'suppliers', 'customers', 'employees'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('branch_id');
            $t->dropColumn(['role', 'is_active', 'must_change_password', 'last_login_at', 'last_login_ip']);
        });
        Schema::dropIfExists('branches');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hasil stok opname menunggu persetujuan owner sebelum stok berubah (PRD bagian 9). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('opname_number')->unique();
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->string('rejection_reason')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->dateTime('decided_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'branch_id']);
        });

        Schema::create('stock_opname_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('system_qty', 15, 2);
            $t->decimal('counted_qty', 15, 2);
            $t->decimal('diff', 15, 2);
            $t->string('reason', 100);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
    }
};

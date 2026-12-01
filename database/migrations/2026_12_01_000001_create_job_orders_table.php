<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One Job Order per awarded Abstract (a lot gets a PO or a JO, never both). Procurement writes it.
        Schema::create('job_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('abstract_id')->unique()->constrained('abstracts')->restrictOnDelete();
            $table->string('jo_no')->unique();                    // "Project Reference No.", e.g. "JO 2026-08-076"
            $table->date('jo_date');
            $table->string('account_of')->nullable();             // "ACCOUNT OF:" line, free text
            $table->foreignId('twg_supplier_id')->constrained('twg_suppliers')->restrictOnDelete(); // awarded supplier
            // Supplier details are snapshots so the printed JO never changes later.
            $table->string('supplier_name');
            $table->string('supplier_address')->nullable();
            $table->string('supplier_tin')->nullable();
            $table->string('supplier_contact_no')->nullable();
            $table->string('delivery_period')->nullable();        // free text: "3 days", "7 working days"
            $table->string('place_of_delivery')->nullable();      // dropdown (App\Support\PoOptions::places())
            $table->json('deductions')->nullable();              // manual: [{label, rate, amount}]
            $table->decimal('total_amount', 14, 2)->default(0);   // sum of item lines, server computed
            $table->decimal('deductions_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);    // total_amount - deductions_total
            $table->string('approver_name')->nullable();          // left blank by default
            $table->string('approver_position')->nullable();
            $table->string('accountant_name')->nullable();
            $table->string('status')->default('draft');          // draft | created
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('job_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_order_id')->constrained('job_orders')->cascadeOnDelete();
            $table->unsignedBigInteger('rfq_item_id')->nullable();
            $table->foreign('rfq_item_id')->references('id')->on('rfq_items')->nullOnDelete();
            $table->unsignedInteger('sort_order');
            $table->string('line_type')->default('item');         // item | lot_header | note
            $table->string('stock_no')->nullable();
            $table->string('unit')->nullable();
            $table->text('description');
            $table->decimal('quantity', 12, 2)->nullable();
            $table->decimal('unit_cost', 14, 2)->nullable();      // supplier's offered unit price
            $table->decimal('amount', 14, 2)->nullable();         // qty x unit_cost
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_order_items');
        Schema::dropIfExists('job_orders');
    }
};

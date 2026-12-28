<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Catalogue, parties, stock, trade documents (purchase, sales, export), accounts,
 * expenses, export and import logistics, HR and notifications.
 *
 * Money is decimal(16,2) in the document currency, quantities decimal(14,3),
 * costs and prices decimal(16,4). Stock on hand is always the sum of
 * stock_movements; balances are always the sum of journal_lines.
 */
return new class extends Migration
{
    public function up(): void
    {
        $company = fn (Blueprint $t) => $t->foreignId('company_id')->constrained()->restrictOnDelete();

        Schema::create('product_categories', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('parent_id')->nullable()->constrained('product_categories')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('code', 20)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['company_id', 'parent_id']);
        });

        Schema::create('brands', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 120);
            $t->string('country', 80)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('sizes', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 40);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('colors', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 40);
            $t->string('hex', 7)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('racks', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->string('code', 30);
            $t->string('name', 120)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['warehouse_id', 'code']);
        });

        Schema::create('products', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('tax_rate_id')->nullable()->constrained()->nullOnDelete();
            $t->string('sku', 60);
            $t->string('barcode', 60)->nullable();
            $t->string('name', 190);
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->decimal('purchase_price', 16, 4)->default(0);
            $t->decimal('wholesale_price', 16, 4)->default(0);
            $t->decimal('retail_price', 16, 4)->default(0);
            $t->decimal('min_price', 16, 4)->default(0);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->decimal('avg_cost', 16, 4)->default(0);
            $t->decimal('min_stock', 14, 3)->default(0);
            $t->decimal('max_stock', 14, 3)->default(0);
            $t->boolean('has_variants')->default(false);
            $t->boolean('track_batch')->default(false);
            $t->boolean('track_expiry')->default(false);
            $t->string('status', 20)->default('active');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'sku']);
            $t->index(['company_id', 'barcode']);
            $t->index(['company_id', 'status']);
        });

        Schema::create('product_variants', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('size_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $t->string('sku', 60);
            $t->string('barcode', 60)->nullable();
            $t->decimal('price_adjust', 16, 4)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'sku']);
            $t->index(['company_id', 'barcode']);
        });

        Schema::create('party_categories', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('type', 10);
            $t->string('name', 80);
            $t->timestamps();
            $t->unique(['company_id', 'type', 'name']);
        });

        foreach (['customers', 'suppliers'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($company) {
                $t->id();
                $company($t);
                $t->foreignId('party_category_id')->nullable()->constrained()->nullOnDelete();
                $t->string('code', 20);
                $t->string('type', 15)->default('local');
                $t->string('company_name', 190);
                $t->string('contact_person', 120)->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('email', 190)->nullable();
                $t->text('address')->nullable();
                $t->string('country', 80)->default('Bangladesh');
                $t->char('currency', 3)->default('BDT');
                $t->decimal('credit_limit', 16, 2)->default(0);
                $t->unsignedSmallInteger('payment_terms_days')->default(0);
                $t->decimal('opening_balance', 16, 2)->default(0);
                $t->date('opening_date')->nullable();
                $t->string('bin_number', 40)->nullable();
                $t->text('notes')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->softDeletes();
                $t->unique(['company_id', 'code']);
                $t->index(['company_id', 'company_name']);
            });
        }

        Schema::create('customer_prices', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->decimal('price', 16, 4);
            $t->timestamps();
            $t->unique(['customer_id', 'product_id']);
        });

        Schema::create('accounts', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('parent_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $t->string('code', 20);
            $t->string('name', 120);
            $t->string('type', 12);
            $t->string('kind', 30)->nullable();
            $t->boolean('is_group')->default(false);
            $t->boolean('is_system')->default(false);
            $t->string('bank_name', 120)->nullable();
            $t->string('account_number', 60)->nullable();
            $t->string('bank_branch', 120)->nullable();
            $t->decimal('opening_debit', 16, 2)->default(0);
            $t->decimal('opening_credit', 16, 2)->default(0);
            $t->date('opening_date')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
            $t->index(['company_id', 'kind']);
            $t->index(['company_id', 'type']);
        });

        Schema::create('lcs', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('direction', 10);
            $t->string('number', 60);
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('issuing_bank', 160)->nullable();
            $t->string('advising_bank', 160)->nullable();
            $t->decimal('value', 16, 2)->default(0);
            $t->char('currency', 3)->default('USD');
            $t->decimal('tolerance_percent', 5, 2)->default(0);
            $t->date('issue_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->date('last_shipment_date')->nullable();
            $t->string('exp_number', 60)->nullable();
            $t->string('ud_number', 60)->nullable();
            $t->string('up_number', 60)->nullable();
            $t->string('status', 20)->default('open');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'number']);
            $t->index(['company_id', 'expiry_date']);
        });

        foreach (['shipping_lines', 'forwarders'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($company) {
                $t->id();
                $company($t);
                $t->string('name', 160);
                $t->string('contact_person', 120)->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('email', 190)->nullable();
                $t->text('address')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->unique(['company_id', 'name']);
            });
        }

        Schema::create('ports', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 120);
            $t->string('code', 10)->nullable();
            $t->string('country', 80);
            $t->string('kind', 10)->default('sea');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('documents', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('type', 30);
            $t->string('number', 40);
            $t->string('reference', 80)->nullable();
            $t->date('date');
            $t->date('due_date')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('documents')->nullOnDelete();
            $t->string('status', 20)->default('draft');
            $t->string('payment_status', 10)->nullable();
            $t->string('sale_type', 10)->nullable();
            $t->string('channel', 15)->nullable();
            $t->char('currency', 3)->default('BDT');
            $t->decimal('exchange_rate', 16, 6)->default(1);
            $t->decimal('subtotal', 16, 2)->default(0);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->decimal('discount_total', 16, 2)->default(0);
            $t->decimal('tax_total', 16, 2)->default(0);
            $t->decimal('freight', 16, 2)->default(0);
            $t->decimal('other_cost', 16, 2)->default(0);
            $t->decimal('customs_cost', 16, 2)->default(0);
            $t->decimal('total', 16, 2)->default(0);
            $t->decimal('paid_total', 16, 2)->default(0);
            $t->decimal('cost_total', 16, 2)->default(0);
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->decimal('commission_amount', 16, 2)->default(0);
            $t->foreignId('salesperson_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('lc_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_exchange')->default(false);
            $t->boolean('moves_stock')->default(false);
            $t->string('incoterm', 10)->nullable();
            $t->string('payment_terms', 160)->nullable();
            $t->string('port_of_loading', 120)->nullable();
            $t->string('port_of_discharge', 120)->nullable();
            $t->text('shipping_address')->nullable();
            $t->text('notes')->nullable();
            $t->text('terms')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'type', 'number']);
            $t->index(['company_id', 'type', 'date']);
            $t->index(['company_id', 'type', 'status']);
            $t->index('customer_id');
            $t->index('supplier_id');
        });

        Schema::create('document_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->foreignId('source_line_id')->nullable()->constrained('document_lines')->nullOnDelete();
            $t->string('description', 255)->nullable();
            $t->decimal('qty', 14, 3);
            $t->decimal('done_qty', 14, 3)->default(0);
            $t->decimal('unit_price', 16, 4)->default(0);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->decimal('tax_percent', 6, 3)->default(0);
            $t->decimal('line_total', 16, 2)->default(0);
            $t->decimal('unit_cost', 16, 4)->default(0);
            $t->string('batch_no', 60)->nullable();
            $t->date('expiry_date')->nullable();
            $t->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('cartons')->nullable();
            $t->decimal('net_weight', 12, 3)->nullable();
            $t->decimal('gross_weight', 12, 3)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->index('product_id');
        });

        Schema::create('shipments', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('number', 40);
            $t->string('direction', 10);
            $t->foreignId('lc_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('mode', 10)->default('sea');
            $t->foreignId('shipping_line_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('forwarder_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('port_of_loading_id')->nullable()->constrained('ports')->nullOnDelete();
            $t->foreignId('port_of_discharge_id')->nullable()->constrained('ports')->nullOnDelete();
            $t->string('booking_number', 60)->nullable();
            $t->string('bl_number', 60)->nullable();
            $t->string('awb_number', 60)->nullable();
            $t->string('coo_number', 60)->nullable();
            $t->string('vessel', 120)->nullable();
            $t->date('etd')->nullable();
            $t->date('eta')->nullable();
            $t->date('shipped_on')->nullable();
            $t->date('arrived_on')->nullable();
            $t->string('status', 20)->default('planned');
            $t->decimal('freight_cost', 16, 2)->default(0);
            $t->decimal('clearing_cost', 16, 2)->default(0);
            $t->decimal('customs_cost', 16, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'number']);
        });

        Schema::create('containers', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('number', 30);
            $t->string('size', 10)->default('40HC');
            $t->string('seal_number', 40)->nullable();
            $t->unsignedInteger('cartons')->nullable();
            $t->decimal('gross_weight', 12, 3)->nullable();
            $t->timestamps();
        });

        Schema::create('stock_entries', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);
            $t->string('number', 40);
            $t->date('date');
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->foreignId('to_warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $t->string('status', 15)->default('draft');
            $t->string('reason', 255)->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'type', 'number']);
            $t->index(['company_id', 'type', 'date']);
        });

        Schema::create('stock_entry_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('to_rack_id')->nullable()->constrained('racks')->nullOnDelete();
            $t->string('batch_no', 60)->nullable();
            $t->date('expiry_date')->nullable();
            $t->decimal('qty', 14, 3);
            $t->decimal('system_qty', 14, 3)->nullable();
            $t->decimal('unit_cost', 16, 4)->default(0);
            $t->string('note', 255)->nullable();
        });

        Schema::create('stock_movements', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $t->string('batch_no', 60)->nullable();
            $t->date('expiry_date')->nullable();
            $t->date('date');
            $t->string('type', 25);
            $t->decimal('qty_in', 14, 3)->default(0);
            $t->decimal('qty_out', 14, 3)->default(0);
            $t->decimal('unit_cost', 16, 4)->default(0);
            $t->nullableMorphs('source');
            $t->string('note', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['company_id', 'product_id', 'warehouse_id']);
            $t->index(['company_id', 'date']);
            $t->index(['company_id', 'type']);
        });

        Schema::create('journal_entries', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 40);
            $t->date('date');
            $t->string('type', 15);
            $t->string('narration', 255)->nullable();
            $t->nullableMorphs('source');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['company_id', 'date']);
            $t->index(['company_id', 'type']);
        });

        Schema::create('journal_lines', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->string('party_type', 12)->nullable();
            $t->unsignedBigInteger('party_id')->nullable();
            $t->decimal('debit', 16, 2)->default(0);
            $t->decimal('credit', 16, 2)->default(0);
            $t->string('memo', 255)->nullable();
            $t->date('reconciled_on')->nullable();
            $t->index('account_id');
            $t->index(['party_type', 'party_id']);
        });

        Schema::create('payments', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 40);
            $t->string('direction', 10);
            $t->date('date');
            $t->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 16, 2);
            $t->char('currency', 3)->default('BDT');
            $t->decimal('exchange_rate', 16, 6)->default(1);
            $t->string('method', 20)->default('cash');
            $t->string('reference', 80)->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'number']);
            $t->index(['company_id', 'date']);
        });

        Schema::create('payment_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 16, 2);
        });

        Schema::create('departments', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 120);
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('designations', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name', 120);
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('employees', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('designation_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('code', 20);
            $t->string('name', 120);
            $t->string('phone', 40)->nullable();
            $t->string('email', 190)->nullable();
            $t->text('nid_number')->nullable();
            $t->text('address')->nullable();
            $t->date('join_date')->nullable();
            $t->decimal('basic_salary', 16, 2)->default(0);
            $t->decimal('allowance', 16, 2)->default(0);
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('expenses', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 40);
            $t->string('direction', 10);
            $t->date('date');
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->foreignId('paid_account_id')->constrained('accounts')->restrictOnDelete();
            $t->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 16, 2);
            $t->string('payee', 120)->nullable();
            $t->string('reference', 80)->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 10)->default('pending');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'number']);
            $t->index(['company_id', 'date']);
        });

        Schema::create('attendances', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('status', 10);
            $t->time('check_in')->nullable();
            $t->time('check_out')->nullable();
            $t->string('note', 255)->nullable();
            $t->timestamps();
            $t->unique(['employee_id', 'date']);
            $t->index(['company_id', 'date']);
        });

        Schema::create('leaves', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);
            $t->date('from_date');
            $t->date('to_date');
            $t->decimal('days', 5, 1);
            $t->string('reason', 255)->nullable();
            $t->string('status', 10)->default('pending');
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payrolls', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->date('month');
            $t->decimal('basic', 16, 2)->default(0);
            $t->decimal('allowance', 16, 2)->default(0);
            $t->decimal('commission', 16, 2)->default(0);
            $t->decimal('bonus', 16, 2)->default(0);
            $t->decimal('deduction', 16, 2)->default(0);
            $t->decimal('advance_deduction', 16, 2)->default(0);
            $t->decimal('net', 16, 2)->default(0);
            $t->string('status', 10)->default('draft');
            $t->date('paid_on')->nullable();
            $t->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['employee_id', 'month']);
        });

        Schema::create('employee_advances', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->date('date');
            $t->decimal('amount', 16, 2);
            $t->decimal('recovered', 16, 2)->default(0);
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('performance_reviews', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('period', 30);
            $t->unsignedTinyInteger('rating');
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->text('two_factor_secret')->nullable()->after('theme');
            $t->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $t->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });

        foreach ([
            'notifications', 'performance_reviews', 'employee_advances', 'payrolls', 'leaves', 'attendances',
            'expenses', 'employees', 'designations', 'departments', 'payment_allocations', 'payments',
            'journal_lines', 'journal_entries', 'stock_movements', 'stock_entry_lines', 'stock_entries',
            'containers', 'shipments', 'document_lines', 'documents', 'ports', 'forwarders', 'shipping_lines',
            'lcs', 'accounts', 'customer_prices', 'suppliers', 'customers', 'party_categories',
            'product_variants', 'products', 'racks', 'colors', 'sizes', 'brands', 'product_categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A cash drawer session: opened with a float, closed with a counted amount.
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('opening_cash', 12, 2)->default(0);
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->string('closing_note', 500)->nullable();
            $table->string('status', 12)->default('open')->index();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 60);
            $table->decimal('amount', 12, 2);
            $table->string('note', 500)->nullable();
            $table->date('expense_date')->index();
            $table->timestamps();
        });

        // Every movement of cash in a register, so the closing total is always explainable.
        Schema::create('cash_register_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->cascadeOnDelete();
            $table->string('type', 12);
            $table->decimal('amount', 12, 2);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Drafts, quotations and suspended carts. Stock is not touched until the cart is sold.
        Schema::create('pos_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 12)->index();
            $table->string('reference', 20)->unique();
            $table->json('customer');
            $table->string('table_name', 60)->nullable();
            $table->foreignId('service_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('kitchen_order')->default(false);
            $table->json('items');
            $table->string('discount_type', 10)->default('fixed');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 12)->default('website')->after('id')->index();
            $table->foreignId('cash_register_id')->nullable()->after('source')->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('cash_register_id')->constrained('users')->nullOnDelete();
            $table->string('table_name', 60)->nullable()->after('customer_note');
            $table->foreignId('service_staff_id')->nullable()->after('table_name')->constrained('users')->nullOnDelete();
            $table->boolean('kitchen_order')->default(false)->after('service_staff_id');
            $table->decimal('cash_tendered', 12, 2)->nullable()->after('total');
            $table->decimal('change_due', 12, 2)->nullable()->after('cash_tendered');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 60)->nullable()->unique()->after('name');
        });
        DB::table('products')->whereNull('sku')->orderBy('id')->each(function ($product) {
            DB::table('products')->where('id', $product->id)->update(['sku' => 'FS'.str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);
        });

        DB::table('permissions')->insertOrIgnore([
            'name' => 'pos.manage',
            'description' => 'Sell at the counter with the POS, open and close the cash register',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('sku'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_register_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('service_staff_id');
            $table->dropColumn(['source', 'table_name', 'kitchen_order', 'cash_tendered', 'change_due']);
        });
        Schema::dropIfExists('pos_holds');
        Schema::dropIfExists('cash_register_transactions');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('cash_registers');
        DB::table('permissions')->where('name', 'pos.manage')->delete();
    }
};

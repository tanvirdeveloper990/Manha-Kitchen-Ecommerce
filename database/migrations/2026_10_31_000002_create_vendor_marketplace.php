<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('shop_name', 120);
            $table->string('slug', 140)->unique();
            $table->string('phone', 30);
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->string('payout_method', 20)->nullable();
            $table->string('payout_account_name', 120)->nullable();
            $table->string('payout_account_number', 60)->nullable();
            $table->string('payout_details', 500)->nullable();
            // Only an admin sets this. A vendor cannot be approved until it has a value.
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('brand_id')->constrained()->nullOnDelete();
            $table->string('approval_status', 16)->default('approved')->after('status')->index();
            $table->text('approval_note')->nullable()->after('approval_status');
        });

        // Commission is copied onto each order line so later rate changes never alter past earnings.
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('variant_id')->constrained()->nullOnDelete();
            $table->decimal('commission_rate', 5, 2)->nullable()->after('total');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('commission_rate');
            $table->decimal('vendor_earning', 12, 2)->default(0)->after('commission_amount');
        });

        Schema::create('vendor_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20);
            $table->string('account_name', 120);
            $table->string('account_number', 60);
            $table->string('vendor_note', 500)->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('admin_note', 500)->nullable();
            $table->string('transaction_reference', 120)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        DB::table('permissions')->insertOrIgnore([
            'name' => 'vendors.manage',
            'description' => 'Approve vendors, vendor products and vendor withdrawals',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_withdrawals');
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['commission_rate', 'commission_amount', 'vendor_earning']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['approval_status', 'approval_note']);
        });
        Schema::dropIfExists('vendors');
        DB::table('permissions')->where('name', 'vendors.manage')->delete();
    }
};

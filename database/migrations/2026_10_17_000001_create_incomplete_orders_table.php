<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('incomplete_orders', function (Blueprint $t) {
            $t->id(); $t->string('session_key',64)->unique();
            $t->string('customer_name',160)->nullable(); $t->string('phone',40)->nullable();
            $t->text('address')->nullable(); $t->json('items');
            $t->decimal('subtotal',12,2)->default(0); $t->string('stage')->default('cart'); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('incomplete_orders'); }
};

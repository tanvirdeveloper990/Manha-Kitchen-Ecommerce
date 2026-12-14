<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('orders', fn (Blueprint $table) => $table->string('ip_address',45)->nullable()->index());
        Schema::table('users', fn (Blueprint $table) => $table->string('last_ip_address',45)->nullable());
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id(); $table->string('ip_address',45)->unique();
            $table->unsignedBigInteger('blocked_by')->nullable(); $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('blocked_ips');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('ip_address'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_ip_address'));
    }
};

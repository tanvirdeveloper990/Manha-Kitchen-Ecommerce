<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'best_product')) {
                $table->boolean('best_product')->default(false)->after('new_arrival');
            }
            if (! Schema::hasColumn('products', 'top_rated')) {
                $table->boolean('top_rated')->default(false)->after('best_product');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['best_product', 'top_rated']);
        });
    }
};

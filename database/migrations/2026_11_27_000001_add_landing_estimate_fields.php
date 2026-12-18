<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->string('customer_whatsapp', 24)->nullable());
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('bulk_discount')->default(false);
            $table->unsignedInteger('design_fee')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('customer_whatsapp'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['bulk_discount', 'design_fee']));
    }
};

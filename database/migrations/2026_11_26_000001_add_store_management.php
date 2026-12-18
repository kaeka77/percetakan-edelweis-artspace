<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('active')->default(true);
            $table->boolean('sample')->default(true);
            $table->unsignedSmallInteger('minimum_quantity')->default(1);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->string('slug')->primary();
            $table->string('name');
            $table->string('detail');
            $table->string('icon')->default('design');
        });

        foreach (config('storefront.categories') as $slug => $category) {
            DB::table('categories')->insert(['slug' => $slug] + $category);
        }

        Schema::create('store_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('values');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->char('checkout_key', 64)->unique();
            $table->string('customer', 80);
            $table->string('status')->default('waiting')->index();
            $table->json('items');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('categories');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['active', 'sample', 'minimum_quantity']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};

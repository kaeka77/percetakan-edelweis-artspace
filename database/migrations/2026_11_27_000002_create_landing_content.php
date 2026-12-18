<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('featured_on_home')->default(false);
            $table->foreign('category')->references('slug')->on('categories')->restrictOnDelete();
        });

        DB::table('products')->whereIn('slug', ['banner-custom', 'sablon-kaos', 'jasa-desain-grafis'])
            ->update(['featured_on_home' => true]);

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('reference_key')->nullable()->unique();
            $table->string('category');
            $table->foreign('category')->references('slug')->on('categories')->restrictOnDelete();
            $table->string('title');
            $table->string('cover_title')->nullable();
            $table->string('cover_caption')->nullable();
            $table->text('description');
            $table->string('photo')->nullable();
            $table->string('icon')->default('crown');
            $table->string('tone')->default('dark');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('store_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('reference_key')->nullable()->unique();
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_faqs');
        Schema::dropIfExists('portfolio_projects');
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category']);
            $table->dropColumn('featured_on_home');
        });
    }
};

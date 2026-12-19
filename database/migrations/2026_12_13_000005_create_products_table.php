<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('name');
            $table->string('brand', 100)->nullable()->index();
            $table->string('model', 100)->nullable();
            $table->text('description')->nullable();
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('sell_price', 12, 2)->default(0);
            $table->integer('stock_qty')->default(0);       // running total, kept in sync by inventory_movements
            $table->unsignedInteger('reorder_level')->default(5); // low-stock alert threshold
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->json('specs')->nullable();              // socket, ram_type, tdp, wattage, form_factor...
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['latinos', 'distribuidora'])->default('latinos');
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'sort_order'], 'catalog_categories_tenant_mod_sort');
            $table->index(['tenant_id', 'is_active'], 'catalog_categories_tenant_active');
        });

        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['latinos', 'distribuidora'])->default('latinos');
            $table->foreignId('category_id')->constrained('catalog_categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku', 64)->nullable();
            $table->text('description')->nullable();
            $table->string('unit_label', 80)->nullable();
            $table->decimal('price', 8, 2);
            $table->decimal('promo_price', 8, 2)->nullable();
            $table->boolean('is_weekly_offer')->default(false);
            $table->integer('stock_qty')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'is_active'], 'catalog_products_tenant_mod_active');
            $table->index(['tenant_id', 'category_id', 'is_weekly_offer'], 'catalog_products_tenant_cat_offer');
        });

        Schema::create('catalog_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['latinos', 'distribuidora'])->default('latinos');
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('order_code', 32)->unique();
            $table->string('delivery_zone', 120);
            $table->string('delivery_slot', 80);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('total', 10, 2);
            $table->enum('status', ['pending', 'confirmed', 'preparing', 'delivered', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'status'], 'catalog_orders_tenant_mod_status');
            $table->index(['tenant_id', 'created_at'], 'catalog_orders_tenant_created');
        });

        Schema::create('catalog_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('catalog_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('catalog_products')->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 8, 2);
            $table->decimal('line_total', 10, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'order_id'], 'catalog_order_items_tenant_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_order_items');
        Schema::dropIfExists('catalog_orders');
        Schema::dropIfExists('catalog_products');
        Schema::dropIfExists('catalog_categories');
    }
};

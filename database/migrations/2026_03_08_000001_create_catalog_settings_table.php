<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['latinos', 'distribuidora'])->default('latinos');
            $table->boolean('delivery_enabled')->default(true);
            $table->json('delivery_slots')->nullable();
            $table->boolean('pickup_enabled')->default(true);
            $table->string('pickup_label', 80)->default('Recogida en tienda');
            $table->decimal('delivery_fee', 10, 2)->nullable();
            $table->decimal('free_delivery_from', 10, 2)->nullable();
            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->json('payment_methods')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'module_key'], 'catalog_settings_tenant_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_settings');
    }
};

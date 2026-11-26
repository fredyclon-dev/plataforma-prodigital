<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'sort_order']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('restaurant_dishes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('restaurant_categories')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2);
            $table->json('allergens')->nullable();
            $table->boolean('is_vegetarian')->default(false);
            $table->boolean('is_gluten_free')->default(false);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'category_id', 'is_available']);
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('capacity');
            $table->enum('zone', ['interior', 'terraza'])->default('interior');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'zone', 'is_active']);
        });

        Schema::create('restaurant_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->date('date');
            $table->time('time_slot');
            $table->unsignedSmallInteger('party_size');
            $table->enum('zone_preference', ['interior', 'terraza', 'indiferente'])->default('indiferente');
            $table->enum('status', ['confirmed', 'cancelled', 'seated', 'completed'])->default('confirmed');
            $table->text('notes')->nullable();
            $table->string('booking_code', 32)->unique();
            $table->timestamps();

            $table->unique(['tenant_id', 'table_id', 'date', 'time_slot'], 'restaurant_reservations_unique_table_slot');
            $table->index(['tenant_id', 'date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_reservations');
        Schema::dropIfExists('restaurant_tables');
        Schema::dropIfExists('restaurant_dishes');
        Schema::dropIfExists('restaurant_categories');
    }
};

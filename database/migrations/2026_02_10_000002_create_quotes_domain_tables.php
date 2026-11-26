<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['reformas', 'limpieza'])->default('reformas');
            $table->string('name');
            $table->enum('unit_type', ['m2', 'hora', 'vivienda', 'proyecto'])->default('m2');
            $table->decimal('base_price', 10, 2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'is_active'], 'service_packages_tenant_mod_active');
        });

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['reformas', 'limpieza'])->default('reformas');
            $table->string('title');
            $table->string('location', 120)->nullable();
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('completion_days')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'is_featured'], 'portfolio_projects_tenant_mod_feat');
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('module_key', ['reformas', 'limpieza'])->default('reformas');
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('quote_code', 32)->unique();
            $table->string('service_type', 120);
            $table->decimal('estimated_area_or_hours', 8, 2)->default(1);
            $table->string('location_zone', 120);
            $table->date('preferred_date')->nullable();
            $table->decimal('estimated_budget', 10, 2)->nullable();
            $table->enum('status', ['new', 'contacted', 'quoted', 'won', 'lost'])->default('new');
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'module_key', 'status'], 'quote_requests_tenant_mod_status');
            $table->index(['tenant_id', 'created_at'], 'quote_requests_tenant_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('portfolio_projects');
        Schema::dropIfExists('service_packages');
    }
};

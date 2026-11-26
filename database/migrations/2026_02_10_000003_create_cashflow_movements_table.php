<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cashflow_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('type', ['income', 'expense']);
            $table->string('category', 64);
            $table->string('concept', 255);
            $table->decimal('amount', 10, 2);
            $table->date('movement_date');
            $table->enum('payment_method', ['cash', 'card', 'transfer', 'sepa'])->default('card');
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'movement_date', 'type'], 'cashflow_tenant_date_type');
            $table->index(['tenant_id', 'payment_method'], 'cashflow_tenant_method');
            $table->unique(['tenant_id', 'source_type', 'source_id'], 'cashflow_unique_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashflow_movements');
    }
};

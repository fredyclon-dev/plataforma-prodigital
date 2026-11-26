<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('nif', 32)->nullable();
            $table->string('email');
            $table->string('phone', 32)->nullable();
            $table->string('brand_color', 7)->default('#1B4332');
            $table->string('logo_path')->nullable();
            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending');
            $table->string('stripe_customer_id')->nullable()->index();
            $table->string('subscription_status', 40)->nullable()->default('incomplete');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};

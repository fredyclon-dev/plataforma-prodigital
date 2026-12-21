<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_orders', function (Blueprint $table) {
            $table->string('fulfilment', 20)->default('delivery')->after('order_code');
            $table->string('delivery_zone', 120)->nullable()->change();
            $table->decimal('delivery_fee', 10, 2)->default(0)->after('subtotal');
            $table->string('payment_method', 32)->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('catalog_orders', function (Blueprint $table) {
            $table->dropColumn(['fulfilment', 'delivery_fee', 'payment_method']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('hero_title')->nullable()->after('logo_path');
            $table->text('hero_subtitle')->nullable()->after('hero_title');
            $table->string('hero_image_path')->nullable()->after('hero_subtitle');
            $table->json('gallery_images')->nullable()->after('hero_image_path');
            $table->string('address')->nullable()->after('gallery_images');
            $table->string('opening_hours')->nullable()->after('address');
            $table->string('whatsapp_phone', 32)->nullable()->after('opening_hours');
        });

        Schema::table('barbers', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('specialty');
        });
    }

    public function down(): void
    {
        Schema::table('barbers', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'hero_title',
                'hero_subtitle',
                'hero_image_path',
                'gallery_images',
                'address',
                'opening_hours',
                'whatsapp_phone',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description');
            $table->string('icon_key', 40)->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order', 'id'], 'service_categories_active_order_idx');
            $table->index(['is_active', 'is_featured', 'sort_order', 'id'], 'service_categories_featured_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_categories');
    }
};

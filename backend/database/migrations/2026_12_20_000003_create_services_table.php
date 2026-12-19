<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('service_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->string('short_description', 500);
            $table->mediumText('description');
            $table->string('icon_key', 40)->nullable();
            $table->string('price_type', 20)->default('contact_us');
            $table->decimal('price_amount', 10, 2)->nullable();
            $table->string('price_unit', 40)->nullable();
            $table->string('price_note', 500)->nullable();
            $table->string('turnaround', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();

            $table->unique(['category_id', 'slug'], 'services_category_slug_unique');
            $table->index(['category_id', 'is_active', 'sort_order', 'id'], 'services_category_order_idx');
            $table->index(['is_active', 'is_featured', 'sort_order', 'id'], 'services_featured_idx');
        });

        SchemaChecks::add('services', 'chk_services_price_type', "price_type IN ('fixed','starting_from','contact_us')");
        SchemaChecks::add('services', 'chk_services_price_shape', "(price_type = 'contact_us' AND price_amount IS NULL AND price_unit IS NULL) OR (price_type IN ('fixed','starting_from') AND price_amount IS NOT NULL AND price_amount >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};

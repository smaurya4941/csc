<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->restrictOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnDelete();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['is_active', 'sort_order', 'id'], 'faqs_active_order_idx');
            $table->index(['category_id', 'is_active', 'sort_order', 'id'], 'faqs_category_order_idx');
            $table->index(['service_id', 'is_active', 'sort_order', 'id'], 'faqs_service_order_idx');
        });

        // General (both null), category-specific or service-specific: never both.
        SchemaChecks::add('faqs', 'chk_faqs_single_scope', 'category_id IS NULL OR service_id IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};

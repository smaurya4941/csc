<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_post_service', function (Blueprint $table) {
            $table->foreignId('blog_post_id')->constrained('blog_posts')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);

            $table->primary(['blog_post_id', 'service_id']);
            $table->index(['blog_post_id', 'sort_order', 'service_id'], 'blog_post_service_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_service');
    }
};

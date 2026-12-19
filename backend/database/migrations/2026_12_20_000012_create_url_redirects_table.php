<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('url_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('source_path', 360)->unique();
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->cascadeOnDelete();
            $table->foreignId('blog_post_id')->nullable()->constrained('blog_posts')->cascadeOnDelete();
            $table->timestamps();
        });

        SchemaChecks::add('url_redirects', 'chk_redirect_single_target', '(category_id IS NOT NULL) + (service_id IS NOT NULL) + (blog_post_id IS NOT NULL) = 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('url_redirects');
    }
};

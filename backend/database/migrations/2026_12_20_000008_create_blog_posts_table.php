<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 120)->unique();
            $table->string('excerpt', 600);
            $table->mediumText('content');
            $table->string('author_name', 120);
            $table->foreignId('featured_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at', 'id'], 'blog_posts_public_idx');
        });

        SchemaChecks::add('blog_posts', 'chk_blog_status', "status IN ('draft','published')");
        SchemaChecks::add('blog_posts', 'chk_blog_published_date', "status = 'draft' OR published_at IS NOT NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};

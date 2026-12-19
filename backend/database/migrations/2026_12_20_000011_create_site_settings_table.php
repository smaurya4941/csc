<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Singleton: the only permitted row has id = 1 (enforced by a CHECK on MySQL-family databases).
        Schema::create('site_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('site_name', 120);
            $table->string('tagline', 255);
            $table->foreignId('logo_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('favicon_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('default_share_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->boolean('is_demo')->default(true);
            $table->json('phones');
            $table->string('whatsapp_number', 16)->nullable();
            $table->string('email', 254)->nullable();
            $table->text('address')->nullable();
            $table->string('working_hours', 255)->nullable();
            $table->string('map_url', 2048)->nullable();
            $table->json('social_links');
            $table->string('hero_headline', 200);
            $table->string('hero_description', 600);
            $table->json('hero_trust_items');
            $table->json('home_steps');
            $table->json('statistics');
            $table->json('testimonials');
            $table->text('about_story');
            $table->text('about_mission');
            $table->json('about_values');
            $table->json('team');
            $table->json('credentials');
            $table->string('footer_text', 500);
            $table->string('disclaimer_text', 500);
            $table->string('default_title_template', 200);
            $table->string('default_meta_description', 320);
            $table->json('page_seo');
            $table->boolean('allow_indexing')->default(false);
            $table->boolean('sitemap_enabled')->default(true);
            $table->timestamps();
        });

        SchemaChecks::add('site_settings', 'chk_site_settings_singleton', 'id = 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};

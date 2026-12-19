<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->mediumText('content');
            $table->unsignedInteger('version')->default(1);
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
        });

        SchemaChecks::add('legal_pages', 'chk_legal_slug', "slug IN ('privacy-policy','terms-and-conditions','disclaimer')");
        SchemaChecks::add('legal_pages', 'chk_legal_version', 'version >= 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};

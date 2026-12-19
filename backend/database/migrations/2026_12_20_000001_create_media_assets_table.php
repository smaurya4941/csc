<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255)->unique();
            $table->string('mime_type', 50);
            $table->unsignedInteger('size_bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->string('alt_text', 200)->default('');
            $table->timestamps();
        });

        SchemaChecks::add('media_assets', 'chk_media_mime', "mime_type IN ('image/jpeg','image/png','image/webp')");
        SchemaChecks::add('media_assets', 'chk_media_size', 'size_bytes BETWEEN 1 AND 2097152');
        SchemaChecks::add('media_assets', 'chk_media_dimensions', 'width BETWEEN 1 AND 4096 AND height BETWEEN 1 AND 4096');
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};

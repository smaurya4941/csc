<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('related_services', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('related_service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);

            $table->primary(['service_id', 'related_service_id']);
            $table->index(['service_id', 'sort_order', 'related_service_id'], 'related_services_order_idx');
        });

        SchemaChecks::add('related_services', 'chk_related_not_self', 'service_id <> related_service_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('related_services');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checklist labels only: never customer documents, files or identity numbers.
        Schema::create('service_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('note', 500)->nullable();
            $table->string('group_name', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['service_id', 'sort_order', 'id'], 'service_documents_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_documents');
    }
};

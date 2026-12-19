<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Internal staff notes, never visible to customers. Append-only in V1.0.
        Schema::create('inquiry_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained('inquiries')->cascadeOnDelete();
            // Author link survives only while the account exists; the name snapshot keeps history readable.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 255);
            $table->string('body', 2000);
            $table->timestamps();

            $table->index(['inquiry_id', 'created_at', 'id'], 'inquiry_notes_inquiry_idx');
        });

        SchemaChecks::add('inquiry_notes', 'chk_inquiry_notes_body', 'CHAR_LENGTH(body) >= 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_notes');
    }
};

<?php

use App\Support\SchemaChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guest inquiries only. Deliberately no IP, user agent, files, identity
        // numbers or customer-account reference.
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->char('submission_token', 36)->unique();
            $table->string('type', 20);
            $table->string('full_name', 100);
            $table->string('mobile', 13);
            $table->string('email', 254)->nullable();
            $table->foreignId('service_id')->nullable()->constrained('services')->restrictOnDelete();
            $table->string('service_name', 120)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('source_path', 360);
            $table->dateTime('consent_at');
            $table->unsignedInteger('privacy_policy_version');
            $table->string('status', 20)->default('new');
            $table->dateTime('status_changed_at');
            $table->timestamps();

            $table->index(['created_at', 'id'], 'inquiries_created_idx');
            $table->index(['status', 'created_at', 'id'], 'inquiries_status_idx');
            $table->index(['service_id', 'created_at', 'id'], 'inquiries_service_idx');
            $table->index(['status', 'status_changed_at'], 'inquiries_retention_idx');
            $table->index('mobile', 'inquiries_mobile_idx');
        });

        SchemaChecks::add('inquiries', 'chk_inquiries_type', "type IN ('service','callback','general')");
        SchemaChecks::add('inquiries', 'chk_inquiries_status', "status IN ('new','contacted','in_progress','completed','closed')");
        SchemaChecks::add('inquiries', 'chk_inquiries_mobile', "CHAR_LENGTH(mobile) = 13 AND mobile LIKE '+91%'");
        SchemaChecks::add('inquiries', 'chk_inquiries_service_required', "type = 'general' OR (service_id IS NOT NULL AND service_name IS NOT NULL)");
        SchemaChecks::add('inquiries', 'chk_inquiries_message_required', "type <> 'general' OR message IS NOT NULL");
        SchemaChecks::add('inquiries', 'chk_inquiries_policy_version', 'privacy_policy_version >= 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};

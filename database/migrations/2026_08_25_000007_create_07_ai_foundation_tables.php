<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('provider_type', 30);
            $table->string('api_base_url', 500)->nullable();
            $table->boolean('is_active')->default(1);
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['code'], 'uq_ai_providers_code');
        });

        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('provider_id');
            $table->string('code', 120);
            $table->string('name', 150);
            $table->string('model_type', 20);
            $table->unsignedInteger('context_window')->nullable();
            $table->bigInteger('input_cost_units')->nullable();
            $table->bigInteger('output_cost_units')->nullable();
            $table->boolean('supports_tools')->default(0);
            $table->boolean('supports_vision')->default(0);
            $table->boolean('is_active')->default(1);
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['provider_id', 'code'], 'uq_ai_models_provider_id_code');
        });

        Schema::create('ai_provider_credentials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('provider_id');
            $table->string('credential_name', 120);
            $table->longText('credentials_encrypted');
            $table->boolean('is_platform_default')->default(0);
            $table->string('status', 20);
            $table->timestamp('last_verified_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['provider_id', 'status'], 'idx_ai_provider_credentials_provider_id_status');
        });

        Schema::create('business_ai_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('chat_model_id');
            $table->unsignedBigInteger('embedding_model_id');
            $table->unsignedBigInteger('image_model_id')->nullable();
            $table->unsignedBigInteger('video_model_id')->nullable();
            $table->decimal('temperature', 4, 3)->default(0.3);
            $table->integer('max_output_tokens')->default(1000);
            $table->longText('system_instructions')->nullable();
            $table->decimal('confidence_threshold', 5, 2)->default(75);
            $table->boolean('auto_reply_enabled')->default(0);
            $table->boolean('fallback_to_human')->default(1);
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id'], 'idx_business_ai_settings_business_id_branch_id');
        });

        Schema::create('training_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_category_id')->nullable();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->decimal('weight_percentage', 5, 2);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(1);
            $table->boolean('is_active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_category_id', 'code'], 'uq_training_categories_business_category_id_code');
        });

        Schema::create('training_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('business_category_id')->nullable();
            $table->unsignedBigInteger('training_category_id');
            $table->longText('question');
            $table->text('help_text')->nullable();
            $table->string('answer_type', 30);
            $table->json('options')->nullable();
            $table->boolean('is_ai_generated')->default(0);
            $table->boolean('is_required')->default(1);
            $table->smallInteger('sort_order')->default(0);
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['training_category_id', 'status'], 'idx_training_questions_training_category_id_status');
        });

        Schema::create('business_training_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('selected_model_id')->nullable();
            $table->unsignedBigInteger('started_by');
            $table->string('status', 30);
            $table->decimal('completion_percentage', 5, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'status'], 'idx_business_training_sessions_business_id_branch_id_status');
        });

        Schema::create('business_training_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_session_id');
            $table->unsignedBigInteger('question_id');
            $table->longText('answer_text')->nullable();
            $table->json('answer_json')->nullable();
            $table->unsignedBigInteger('answered_by');
            $table->longText('ai_normalized_answer')->nullable();
            $table->string('approval_status', 20);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['training_session_id', 'question_id'], 'uq_business_training_answers_training_session_id_question_id');
        });

        Schema::create('knowledge_sources', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('source_type', 30);
            $table->string('title', 255);
            $table->string('source_url', 1000)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->string('checksum', 128)->nullable();
            $table->string('status', 30);
            $table->integer('version')->default(1);
            $table->unsignedBigInteger('uploaded_by');
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['business_id', 'branch_id', 'status'], 'idx_knowledge_sources_business_id_branch_id_status');
        });

        Schema::create('knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('knowledge_source_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('title', 255);
            $table->longText('content');
            $table->longText('normalized_content')->nullable();
            $table->string('language_code', 10);
            $table->string('approval_status', 20);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('version')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'approval_status'], 'idx_knowledge_documents_business_id_branch_id_ap_a0a56be7e0');
        });

        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('knowledge_document_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedInteger('chunk_index');
            $table->longText('content');
            $table->unsignedInteger('token_count')->default(0);
            $table->string('vector_reference', 255)->nullable();
            $table->unsignedBigInteger('embedding_model_id');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['knowledge_document_id', 'chunk_index'], 'uq_knowledge_chunks_knowledge_document_id_chunk_index');
            $table->index(['business_id', 'branch_id'], 'idx_knowledge_chunks_business_id_branch_id');
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('provider_id');
            $table->unsignedBigInteger('model_id');
            $table->string('generation_type', 40);
            $table->char('prompt_hash', 64)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('provider_cost_minor')->default(0);
            $table->char('currency', 3)->default('USD');
            $table->unsignedBigInteger('credits_charged')->default(0);
            $table->string('status', 20);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->decimal('confidence_score', 8, 4)->nullable();
            $table->json('request_metadata')->nullable();
            $table->json('response_metadata')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'generation_type', 'created_at'], 'idx_ai_generations_business_id_generation_type_created_at');
        });

        Schema::create('ai_generation_contents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ai_generation_id');
            $table->string('content_type', 30);
            $table->longText('content');
            $table->boolean('is_encrypted')->default(0);
            $table->boolean('is_redacted')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['ai_generation_id', 'content_type'], 'idx_ai_generation_contents_ai_generation_id_content_type');
        });

        Schema::create('ai_lead_analyses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->unsignedBigInteger('ai_generation_id');
            $table->string('temperature', 30);
            $table->decimal('score', 8, 4);
            $table->string('sentiment', 30)->nullable();
            $table->string('intent', 100)->nullable();
            $table->string('budget_detected', 190)->nullable();
            $table->string('location_detected', 190)->nullable();
            $table->string('timeline_detected', 190)->nullable();
            $table->longText('summary');
            $table->text('recommended_action')->nullable();
            $table->json('analysis')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['lead_id', 'created_at'], 'idx_ai_lead_analyses_lead_id_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_lead_analyses');
        Schema::dropIfExists('ai_generation_contents');
        Schema::dropIfExists('ai_generations');
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_documents');
        Schema::dropIfExists('knowledge_sources');
        Schema::dropIfExists('business_training_answers');
        Schema::dropIfExists('business_training_sessions');
        Schema::dropIfExists('training_questions');
        Schema::dropIfExists('training_categories');
        Schema::dropIfExists('business_ai_settings');
        Schema::dropIfExists('ai_provider_credentials');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};

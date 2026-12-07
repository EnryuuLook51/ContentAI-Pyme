<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Generación y evaluación con IA: tipos de contenido, solicitudes (registro
 * experimental de cada llamada al modelo), versiones, evaluaciones y auditoría.
 * Equivale a las tablas 9 a 13 de BaseDatos/contenAI_bd.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('description', 255);
            $table->text('expected_structure');
            $table->timestamps();
        });

        Schema::create('content_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('content_type_id')->constrained('content_types')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('target_audience_id')->nullable()->constrained('target_audiences')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('communication_channel_id')->nullable()->constrained('communication_channels')->nullOnDelete()->cascadeOnUpdate();
            $table->string('experiment_case_code', 50)->nullable()->index()->comment('Agrupa las tres estrategias de un mismo caso');
            $table->enum('prompt_strategy', ['baseline_generic', 'structured_template', 'contextualized_pyme'])->default('contextualized_pyme');
            $table->text('user_instruction');
            $table->json('compiled_context_json')->nullable()->comment('Snapshot del contexto inyectado');
            $table->longText('final_prompt_sent')->comment('Prompt completo enviado (sin claves)');
            $table->string('llm_provider', 60)->default('google_gemini');
            $table->string('llm_model', 80);
            $table->decimal('temperature', 3, 2)->default(0.70);
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->string('error_message', 500)->nullable()->comment('Motivo del fallo (sin datos sensibles)');
            $table->timestamps();
            $table->index(['company_id', 'prompt_strategy']);
        });

        Schema::create('content_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_request_id')->constrained('content_requests')->cascadeOnDelete()->cascadeOnUpdate();
            $table->unsignedInteger('version_number')->default(1);
            $table->enum('origin', ['ai_generated', 'user_edited', 'simulated'])->default('ai_generated');
            $table->string('generated_title', 255)->nullable();
            $table->longText('content_body');
            $table->string('call_to_action', 255)->nullable();
            $table->string('hashtags_or_keywords', 255)->nullable();
            $table->enum('review_status', ['generated', 'under_review', 'modified', 'approved', 'discarded'])->default('generated')->index();
            $table->decimal('edit_distance_ratio', 5, 4)->nullable()->default(0);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['content_request_id', 'version_number']);
        });

        Schema::create('content_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_version_id')->constrained('content_versions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('evaluator_user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->unsignedTinyInteger('brand_alignment_score');
            $table->unsignedTinyInteger('audience_relevance_score');
            $table->unsignedTinyInteger('commercial_clarity_score');
            $table->unsignedTinyInteger('cta_effectiveness_score');
            $table->decimal('overall_score', 3, 2);
            $table->boolean('requires_manual_correction')->default(false);
            $table->enum('perceived_utility', ['useful', 'partially_useful', 'not_useful'])->default('useful');
            $table->text('qualitative_feedback')->nullable();
            $table->timestamps();
            // Un evaluador califica una misma versión una sola vez.
            $table->unique(['content_version_id', 'evaluator_user_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('action', 80);
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('details_json')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['user_id', 'action']);
            $table->index(['entity_type', 'entity_id']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE content_requests ADD CONSTRAINT chk_requests_temperature CHECK (temperature BETWEEN 0 AND 2)');
            DB::statement('ALTER TABLE content_versions ADD CONSTRAINT chk_versions_edit_ratio CHECK (edit_distance_ratio IS NULL OR edit_distance_ratio BETWEEN 0 AND 1)');
            DB::statement('ALTER TABLE content_evaluations ADD CONSTRAINT chk_eval_scores CHECK (brand_alignment_score BETWEEN 1 AND 5 AND audience_relevance_score BETWEEN 1 AND 5 AND commercial_clarity_score BETWEEN 1 AND 5 AND cta_effectiveness_score BETWEEN 1 AND 5)');
            DB::statement('ALTER TABLE content_evaluations ADD CONSTRAINT chk_eval_overall CHECK (overall_score BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('content_evaluations');
        Schema::dropIfExists('content_versions');
        Schema::dropIfExists('content_requests');
        Schema::dropIfExists('content_types');
    }
};

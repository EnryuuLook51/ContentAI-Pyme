<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perfil digital de la PYME: empresa, identidad de marca, públicos objetivo,
 * catálogo de productos/servicios, canales de comunicación y campañas.
 * Equivale a las tablas 3 a 8 de BaseDatos/contenAI_bd.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('Gestor PYME propietario')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('business_name', 180)->comment('Razón social o nombre comercial');
            $table->string('tax_id', 20)->nullable()->comment('RUC opcional');
            $table->string('economic_sector', 120)->index()->comment('Actividad económica');
            $table->text('business_description')->comment('Giro del negocio');
            $table->text('value_proposition')->comment('Propuesta de valor y diferenciadores');
            $table->string('location', 150)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->boolean('is_synthetic')->default(false)->comment('1 = caso sintético (empresa ficticia)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('brand_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('communication_tone', 120);
            $table->string('writing_style', 150);
            $table->text('brand_values');
            $table->text('key_terms')->nullable()->comment('Expresiones propias de la marca a priorizar');
            $table->text('restricted_terms')->nullable()->comment('Palabras o promesas que la IA debe evitar');
            $table->string('default_cta_style', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('target_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('segment_name', 150);
            $table->enum('customer_type', ['B2C', 'B2B', 'B2G', 'MIXED'])->default('B2C');
            $table->text('demographic_profile');
            $table->text('needs_and_pain_points');
            $table->text('buying_motivations')->nullable();
            $table->timestamps();
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('target_audience_id')->nullable()->constrained('target_audiences')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('item_type', ['product', 'service']);
            $table->string('name', 180);
            $table->string('category', 120);
            $table->text('description');
            $table->text('features');
            $table->text('benefits');
            $table->text('restricted_terms')->nullable();
            $table->string('price_reference', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'item_type']);
        });

        Schema::create('communication_channels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->unsignedInteger('max_length_chars')->nullable();
            $table->text('formatting_guidelines')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('target_audience_id')->nullable()->constrained('target_audiences')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('communication_channel_id')->nullable()->constrained('communication_channels')->nullOnDelete()->cascadeOnUpdate();
            $table->string('name', 180);
            $table->string('objective', 255);
            $table->text('key_message');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->enum('status', ['draft', 'active', 'completed', 'archived'])->default('draft');
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE campaigns ADD CONSTRAINT chk_campaigns_dates CHECK (end_date IS NULL OR start_date IS NULL OR end_date >= start_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('communication_channels');
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('target_audiences');
        Schema::dropIfExists('brand_identities');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
        });
        Schema::dropIfExists('companies');
    }
};

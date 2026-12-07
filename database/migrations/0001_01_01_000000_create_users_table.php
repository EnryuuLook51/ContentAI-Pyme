<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seguridad: roles (RBAC), usuarios y sesiones de Laravel.
 * Equivale a las tablas 1 y 2 de BaseDatos/contenAI_bd.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique()->comment('admin, pyme_manager, content_creator, evaluator');
            $table->string('name', 100)->comment('Nombre visible del rol');
            $table->string('description', 255)->nullable()->comment('Alcance de permisos del rol');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete()->cascadeOnUpdate();
            // company_id: empresa a la que pertenece un colaborador (content_creator).
            // La clave foránea se agrega en una migración posterior, cuando ya existe companies.
            $table->unsignedBigInteger('company_id')->nullable()->comment('Empresa del colaborador (content_creator)');
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('password')->comment('Hash bcrypt gestionado por Laravel');
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};

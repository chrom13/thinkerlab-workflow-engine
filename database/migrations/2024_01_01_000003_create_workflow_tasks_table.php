<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('workflow.database.table_prefix', 'workflow_') . 'tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_instance_id')
                ->constrained(config('workflow.database.table_prefix', 'workflow_') . 'process_instances')
                ->onDelete('cascade');
            $table->string('task_key'); // Identificador del paso en la definición
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['user_task', 'service_task', 'script_task', 'exclusive_gateway', 'parallel_gateway']);
            
            // Asignación
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->json('assignee_groups')->nullable(); // Roles que pueden ejecutar
            $table->json('candidates')->nullable(); // Lista de usuarios candidatos
            
            // Configuración de la tarea
            $table->json('form_schema')->nullable(); // Esquema del formulario
            $table->json('task_data')->nullable(); // Datos específicos de la tarea
            $table->json('output_data')->nullable(); // Datos de salida al completar
            
            // Timing
            $table->timestamp('due_date')->nullable();
            $table->integer('priority')->default(50); // 1-100
            
            // Estado
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled', 'failed'])->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users');
            
            $table->timestamps();

            $table->index(['process_instance_id', 'status']);
            $table->index(['assignee_id', 'status']);
            $table->index(['status', 'due_date']);
            $table->index(['type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('workflow.database.table_prefix', 'workflow_') . 'tasks');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('workflow.database.table_prefix', 'workflow_') . 'process_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_definition_id')
                ->constrained(config('workflow.database.table_prefix', 'workflow_') . 'process_definitions')
                ->onDelete('cascade');
            $table->string('business_key')->nullable(); // ID del objeto relacionado (ej: solicitud_123)
            $table->string('current_state');
            $table->json('variables'); // Variables del proceso
            $table->json('context')->nullable(); // Contexto adicional
            $table->foreignId('initiated_by')->constrained('users');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->enum('status', ['running', 'completed', 'cancelled', 'failed'])->default('running');
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['process_definition_id', 'status']);
            $table->index(['business_key']);
            $table->index(['initiated_by']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('workflow.database.table_prefix', 'workflow_') . 'process_instances');
    }
};
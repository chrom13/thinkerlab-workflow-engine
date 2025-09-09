<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('workflow.database.table_prefix', 'workflow_') . 'process_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('key')->unique();
            $table->text('description')->nullable();
            $table->json('definition'); // Workflow definition (steps, transitions, etc.)
            $table->json('metadata')->nullable(); // Additional metadata
            $table->integer('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->string('category')->nullable();
            $table->json('tags')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['key', 'version', 'is_active']);
            $table->index(['category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('workflow.database.table_prefix', 'workflow_') . 'process_definitions');
    }
};
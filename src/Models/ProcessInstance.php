<?php

namespace Thinkerlab\WorkflowEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProcessInstance extends Model
{
    use HasFactory;

    protected $fillable = [
        'process_definition_id',
        'business_key',
        'current_state',
        'variables',
        'context',
        'initiated_by',
        'started_at',
        'completed_at',
        'status',
        'failure_reason',
    ];

    protected $casts = [
        'variables' => 'array',
        'context' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('workflow.database.table_prefix', 'workflow_') . 'process_instances');
    }

    /**
     * Relaciones
     */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(ProcessDefinition::class, 'process_definition_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class);
    }

    public function activeTasks(): HasMany
    {
        return $this->tasks()->whereIn('status', ['pending', 'in_progress']);
    }

    public function completedTasks(): HasMany
    {
        return $this->tasks()->where('status', 'completed');
    }

    public function initiator(): BelongsTo
    {
        $userModel = config('workflow.user_model', \App\Models\User::class);
        return $this->belongsTo($userModel, 'initiated_by');
    }

    /**
     * Scopes
     */
    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByBusinessKey($query, string $businessKey)
    {
        return $query->where('business_key', $businessKey);
    }

    /**
     * Variable management
     */
    public function getVariable(string $key, $default = null)
    {
        return data_get($this->variables, $key, $default);
    }

    public function setVariable(string $key, $value): void
    {
        $variables = $this->variables ?? [];
        data_set($variables, $key, $value);
        $this->update(['variables' => $variables]);
    }

    public function setVariables(array $variables): void
    {
        $currentVariables = $this->variables ?? [];
        $newVariables = array_merge($currentVariables, $variables);
        $this->update(['variables' => $newVariables]);
    }

    public function hasVariable(string $key): bool
    {
        return data_get($this->variables, $key) !== null;
    }

    /**
     * Context management
     */
    public function getContext(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->context ?? [];
        }
        return data_get($this->context, $key, $default);
    }

    public function setContext(string $key, $value): void
    {
        $context = $this->context ?? [];
        data_set($context, $key, $value);
        $this->update(['context' => $context]);
    }

    /**
     * State management
     */
    public function transitionTo(string $newState): void
    {
        $this->update(['current_state' => $newState]);
    }

    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'failure_reason' => $reason,
            'completed_at' => now(),
        ]);
    }

    public function fail(string $reason): void
    {
        $this->update([
            'status' => 'failed',
            'failure_reason' => $reason,
            'completed_at' => now(),
        ]);
    }

    /**
     * Utility methods
     */
    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function getCurrentStep(): ?array
    {
        return $this->definition->getStepByKey($this->current_state);
    }

    public function getDuration(): ?int
    {
        if (!$this->completed_at) {
            return null;
        }
        
        return $this->started_at->diffInMinutes($this->completed_at);
    }

    public function getProgress(): float
    {
        $totalTasks = $this->tasks()->count();
        $completedTasks = $this->completedTasks()->count();
        
        if ($totalTasks === 0) {
            return 0.0;
        }
        
        return round(($completedTasks / $totalTasks) * 100, 2);
    }
}
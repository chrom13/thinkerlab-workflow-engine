<?php

namespace Thinkerlab\WorkflowEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorkflowTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'process_instance_id',
        'task_key',
        'name',
        'description',
        'type',
        'assignee_id',
        'assignee_groups',
        'candidates',
        'form_schema',
        'task_data',
        'output_data',
        'due_date',
        'priority',
        'status',
        'started_at',
        'completed_at',
        'completed_by',
    ];

    protected $casts = [
        'assignee_groups' => 'array',
        'candidates' => 'array',
        'form_schema' => 'array',
        'task_data' => 'array',
        'output_data' => 'array',
        'due_date' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('workflow.database.table_prefix', 'workflow_') . 'tasks');
    }

    /**
     * Relaciones
     */
    public function processInstance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class);
    }

    public function assignee(): BelongsTo
    {
        $userModel = config('workflow.user_model', \App\Models\User::class);
        return $this->belongsTo($userModel, 'assignee_id');
    }

    public function completedBy(): BelongsTo
    {
        $userModel = config('workflow.user_model', \App\Models\User::class);
        return $this->belongsTo($userModel, 'completed_by');
    }

    /**
     * Scopes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assignee_id', $userId);
    }

    public function scopeAssignedToGroup($query, string $groupName)
    {
        return $query->whereJsonContains('assignee_groups', $groupName);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
                    ->whereIn('status', ['pending', 'in_progress']);
    }

    public function scopeByPriority($query, $priority = null)
    {
        if ($priority !== null) {
            return $query->where('priority', $priority);
        }
        return $query->orderBy('priority', 'desc');
    }

    /**
     * Métodos de utilidad
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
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

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isCompleted();
    }

    public function canBeCompletedBy($user): bool
    {
        // Si está asignada específicamente al usuario
        if ($this->assignee_id === $user->id) {
            return true;
        }

        // Si el usuario pertenece a alguno de los grupos asignados
        if ($this->assignee_groups) {
            $userGroups = $user->roles->pluck('name')->toArray();
            return !empty(array_intersect($this->assignee_groups, $userGroups));
        }

        // Si el usuario está en la lista de candidatos
        if ($this->candidates) {
            return in_array($user->id, $this->candidates);
        }

        return false;
    }

    public function start(): void
    {
        $this->update([
            'status' => 'in_progress',
            'started_at' => now()
        ]);
    }

    public function complete(array $outputData = [], ?int $completedBy = null): void
    {
        $this->update([
            'status' => 'completed',
            'output_data' => $outputData,
            'completed_at' => now(),
            'completed_by' => $completedBy ?? auth()->id()
        ]);
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'completed_at' => now(),
            'task_data' => array_merge($this->task_data ?? [], [
                'cancellation_reason' => $reason
            ])
        ]);
    }

    public function fail(string $reason): void
    {
        $this->update([
            'status' => 'failed',
            'completed_at' => now(),
            'task_data' => array_merge($this->task_data ?? [], [
                'failure_reason' => $reason
            ])
        ]);
    }

    public function getDuration(): ?int
    {
        if (!$this->completed_at || !$this->started_at) {
            return null;
        }
        
        return $this->started_at->diffInMinutes($this->completed_at);
    }

    public function getFormField(string $fieldName): ?array
    {
        if (!$this->form_schema || !isset($this->form_schema['fields'])) {
            return null;
        }

        return collect($this->form_schema['fields'])
            ->firstWhere('name', $fieldName);
    }

    public function hasFormField(string $fieldName): bool
    {
        return $this->getFormField($fieldName) !== null;
    }

    public function getOutputValue(string $key, $default = null)
    {
        return data_get($this->output_data, $key, $default);
    }

    public function getPriorityText(): string
    {
        return match(true) {
            $this->priority >= 80 => 'Muy Alta',
            $this->priority >= 60 => 'Alta',
            $this->priority >= 40 => 'Media',
            $this->priority >= 20 => 'Baja',
            default => 'Muy Baja'
        };
    }

    public function getPriorityColor(): string
    {
        return match(true) {
            $this->priority >= 80 => 'red',
            $this->priority >= 60 => 'orange',
            $this->priority >= 40 => 'yellow',
            $this->priority >= 20 => 'blue',
            default => 'gray'
        };
    }
}

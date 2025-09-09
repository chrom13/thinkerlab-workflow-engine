<?php

namespace Thinkerlab\WorkflowEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProcessDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'key',
        'description',
        'definition',
        'metadata',
        'version',
        'is_active',
        'category',
        'tags',
        'created_by',
    ];

    protected $casts = [
        'definition' => 'array',
        'metadata' => 'array',
        'tags' => 'array',
        'is_active' => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('workflow.database.table_prefix', 'workflow_') . 'process_definitions');
    }

    /**
     * Relaciones
     */
    public function instances(): HasMany
    {
        return $this->hasMany(ProcessInstance::class);
    }

    public function creator(): BelongsTo
    {
        $userModel = config('workflow.user_model', \App\Models\User::class);
        return $this->belongsTo($userModel, 'created_by');
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    public function scopeLatestVersion($query)
    {
        return $query->orderBy('version', 'desc');
    }

    /**
     * Métodos de utilidad para el workflow
     */
    public function getSteps(): array
    {
        return $this->definition['steps'] ?? [];
    }

    public function getTransitions(): array
    {
        return $this->definition['transitions'] ?? [];
    }

    public function getStepByKey(string $key): ?array
    {
        $steps = $this->getSteps();
        return collect($steps)->firstWhere('key', $key);
    }

    public function getInitialStep(): ?array
    {
        $steps = $this->getSteps();
        return collect($steps)->firstWhere('type', 'start_event') 
            ?? collect($steps)->first();
    }

    public function getTransitionsFrom(string $stepKey): array
    {
        $transitions = $this->getTransitions();
        return collect($transitions)->where('from', $stepKey)->all();
    }

    public function getTransitionsTo(string $stepKey): array
    {
        $transitions = $this->getTransitions();
        return collect($transitions)->where('to', $stepKey)->all();
    }

    /**
     * Validar si la definición es válida
     */
    public function validate(): array
    {
        $errors = [];
        
        $steps = $this->getSteps();
        $transitions = $this->getTransitions();
        
        if (empty($steps)) {
            $errors[] = 'Process must have at least one step';
        }
        
        // Validar que todos los steps referenciados en transitions existen
        $stepKeys = collect($steps)->pluck('key')->all();
        foreach ($transitions as $transition) {
            if (!in_array($transition['from'], $stepKeys)) {
                $errors[] = "Transition references non-existent step: {$transition['from']}";
            }
            if (!in_array($transition['to'], $stepKeys)) {
                $errors[] = "Transition references non-existent step: {$transition['to']}";
            }
        }
        
        return $errors;
    }

    /**
     * Crear nueva versión
     */
    public function createNewVersion(array $newDefinition): self
    {
        return static::create([
            'name' => $this->name,
            'key' => $this->key,
            'description' => $this->description,
            'definition' => $newDefinition,
            'metadata' => $this->metadata,
            'version' => $this->version + 1,
            'is_active' => true,
            'category' => $this->category,
            'tags' => $this->tags,
            'created_by' => auth()->id(),
        ]);
    }
}
<?php

namespace Thinkerlab\WorkflowEngine\Services;

use Thinkerlab\WorkflowEngine\Models\ProcessDefinition;
use Thinkerlab\WorkflowEngine\Models\ProcessInstance;
use Thinkerlab\WorkflowEngine\Models\WorkflowTask;
use Thinkerlab\WorkflowEngine\Events\ProcessStarted;
use Thinkerlab\WorkflowEngine\Events\ProcessCompleted;
use Thinkerlab\WorkflowEngine\Events\TaskCreated;
use Thinkerlab\WorkflowEngine\Events\TaskCompleted;
use Thinkerlab\WorkflowEngine\Exceptions\WorkflowException;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WorkflowEngine
{
    protected ExpressionLanguage $expressionLanguage;

    public function __construct()
    {
        $this->expressionLanguage = new ExpressionLanguage();
    }

    /**
     * Iniciar un nuevo proceso
     */
    public function startProcess(string $processKey, array $variables = [], ?string $businessKey = null): ProcessInstance
    {
        // Buscar la definición del proceso activa más reciente
        $definition = ProcessDefinition::where('key', $processKey)
            ->where('is_active', true)
            ->latest('version')
            ->first();

        if (!$definition) {
            throw new WorkflowException("Process definition not found: {$processKey}");
        }

        // Validar la definición
        $errors = $definition->validate();
        if (!empty($errors)) {
            throw new WorkflowException("Invalid process definition: " . implode(', ', $errors));
        }

        // Obtener el paso inicial
        $initialStep = $definition->getInitialStep();
        if (!$initialStep) {
            throw new WorkflowException("No initial step found in process definition");
        }

        return DB::transaction(function () use ($definition, $initialStep, $variables, $businessKey) {
            // Crear la instancia del proceso
            $processInstance = ProcessInstance::create([
                'process_definition_id' => $definition->id,
                'business_key' => $businessKey,
                'current_state' => $initialStep['key'],
                'variables' => $variables,
                'initiated_by' => auth()->id() ?? 1, // Default system user
                'started_at' => now(),
                'status' => 'running'
            ]);

            // Disparar evento de proceso iniciado
            event(new ProcessStarted($processInstance));

            // Ejecutar el primer paso
            $this->executeCurrentState($processInstance);

            Log::info('Process started', [
                'process_id' => $processInstance->id,
                'definition_key' => $definition->key,
                'business_key' => $businessKey,
                'initial_state' => $initialStep['key']
            ]);

            return $processInstance;
        });
    }

    /**
     * Completar una tarea
     */
    public function completeTask(WorkflowTask $task, array $formData = []): void
    {
        if ($task->status !== 'pending') {
            throw new WorkflowException("Task {$task->id} is not in pending status");
        }

        DB::transaction(function () use ($task, $formData) {
            // Actualizar la tarea
            $task->update([
                'output_data' => $formData,
                'status' => 'completed',
                'completed_at' => now(),
                'completed_by' => auth()->id()
            ]);

            // Actualizar variables del proceso con los datos del formulario
            $processInstance = $task->processInstance;
            $processInstance->setVariables($formData);

            // Disparar evento de tarea completada
            event(new TaskCompleted($task));

            Log::info('Task completed', [
                'task_id' => $task->id,
                'process_id' => $processInstance->id,
                'completed_by' => auth()->id(),
                'form_data' => $formData
            ]);

            // Avanzar el proceso al siguiente paso
            $this->advanceProcess($processInstance, $task);
        });
    }

    /**
     * Ejecutar el estado actual del proceso
     */
    protected function executeCurrentState(ProcessInstance $processInstance): void
    {
        $definition = $processInstance->definition;
        $currentStep = $definition->getStepByKey($processInstance->current_state);

        if (!$currentStep) {
            throw new WorkflowException("Current step not found: {$processInstance->current_state}");
        }

        switch ($currentStep['type']) {
            case 'user_task':
                $this->createUserTask($processInstance, $currentStep);
                break;
            
            case 'service_task':
                $this->executeServiceTask($processInstance, $currentStep);
                break;
            
            case 'script_task':
                $this->executeScriptTask($processInstance, $currentStep);
                break;
            
            case 'exclusive_gateway':
                $this->evaluateExclusiveGateway($processInstance, $currentStep);
                break;
            
            case 'parallel_gateway':
                $this->evaluateParallelGateway($processInstance, $currentStep);
                break;
            
            case 'end_event':
                $this->completeProcess($processInstance);
                break;
            
            default:
                throw new WorkflowException("Unknown step type: {$currentStep['type']}");
        }
    }

    /**
     * Crear una tarea de usuario
     */
    protected function createUserTask(ProcessInstance $processInstance, array $stepDefinition): void
    {
        $task = WorkflowTask::create([
            'process_instance_id' => $processInstance->id,
            'task_key' => $stepDefinition['key'],
            'name' => $stepDefinition['name'],
            'description' => $stepDefinition['description'] ?? null,
            'type' => 'user_task',
            'assignee_id' => $this->resolveAssignee($stepDefinition, $processInstance),
            'assignee_groups' => $stepDefinition['assignee_groups'] ?? null,
            'candidates' => $stepDefinition['candidates'] ?? null,
            'form_schema' => $stepDefinition['form_schema'] ?? null,
            'task_data' => $stepDefinition['task_data'] ?? null,
            'due_date' => $this->calculateDueDate($stepDefinition),
            'priority' => $stepDefinition['priority'] ?? 50,
            'status' => 'pending'
        ]);

        // Disparar evento de tarea creada
        event(new TaskCreated($task));

        Log::info('User task created', [
            'task_id' => $task->id,
            'process_id' => $processInstance->id,
            'task_key' => $stepDefinition['key']
        ]);
    }

    /**
     * Ejecutar una tarea de servicio
     */
    protected function executeServiceTask(ProcessInstance $processInstance, array $stepDefinition): void
    {
        try {
            $serviceClass = $stepDefinition['service_class'];
            $serviceMethod = $stepDefinition['service_method'] ?? 'execute';

            if (!class_exists($serviceClass)) {
                throw new WorkflowException("Service class not found: {$serviceClass}");
            }

            $service = app($serviceClass);
            
            if (!method_exists($service, $serviceMethod)) {
                throw new WorkflowException("Service method not found: {$serviceClass}::{$serviceMethod}");
            }

            // Ejecutar el servicio
            $result = $service->{$serviceMethod}($processInstance);

            // Si el servicio retorna datos, agregarlos a las variables del proceso
            if (is_array($result)) {
                $processInstance->setVariables($result);
            }

            Log::info('Service task executed', [
                'process_id' => $processInstance->id,
                'service_class' => $serviceClass,
                'service_method' => $serviceMethod
            ]);

            // Continuar al siguiente paso automáticamente
            $this->advanceProcess($processInstance);

        } catch (\Exception $e) {
            Log::error('Service task failed', [
                'process_id' => $processInstance->id,
                'service_class' => $stepDefinition['service_class'],
                'error' => $e->getMessage()
            ]);
            
            $processInstance->fail("Service task failed: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Ejecutar una tarea de script
     */
    protected function executeScriptTask(ProcessInstance $processInstance, array $stepDefinition): void
    {
        try {
            $script = $stepDefinition['script'];
            $variables = $processInstance->variables;

            // Evaluar el script con las variables del proceso
            $result = $this->expressionLanguage->evaluate($script, $variables);

            // Si el script retorna datos, agregarlos a las variables
            if (is_array($result)) {
                $processInstance->setVariables($result);
            }

            Log::info('Script task executed', [
                'process_id' => $processInstance->id,
                'script' => $script
            ]);

            // Continuar al siguiente paso automáticamente
            $this->advanceProcess($processInstance);

        } catch (\Exception $e) {
            Log::error('Script task failed', [
                'process_id' => $processInstance->id,
                'script' => $stepDefinition['script'],
                'error' => $e->getMessage()
            ]);

            $processInstance->fail("Script task failed: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Evaluar un gateway exclusivo (XOR)
     */
    protected function evaluateExclusiveGateway(ProcessInstance $processInstance, array $gateway): void
    {
        $conditions = $gateway['conditions'] ?? [];
        $variables = $processInstance->variables;

        foreach ($conditions as $condition) {
            if ($this->evaluateCondition($condition['expression'], $variables)) {
                $this->transitionTo($processInstance, $condition['target_state']);
                return;
            }
        }

        // Si ninguna condición se cumple, usar el path por defecto
        if (isset($gateway['default_target'])) {
            $this->transitionTo($processInstance, $gateway['default_target']);
        } else {
            throw new WorkflowException("No condition matched in exclusive gateway and no default target specified");
        }
    }

    /**
     * Evaluar un gateway paralelo (AND)
     */
    protected function evaluateParallelGateway(ProcessInstance $processInstance, array $gateway): void
    {
        // Para parallel gateways, crear múltiples tokens/paths
        // Esta es una implementación simplificada
        $targets = $gateway['targets'] ?? [];
        
        foreach ($targets as $target) {
            $this->transitionTo($processInstance, $target);
        }
    }

    /**
     * Completar el proceso
     */
    protected function completeProcess(ProcessInstance $processInstance): void
    {
        $processInstance->complete();

        // Disparar evento de proceso completado
        event(new ProcessCompleted($processInstance));

        Log::info('Process completed', [
            'process_id' => $processInstance->id,
            'business_key' => $processInstance->business_key,
            'duration_minutes' => $processInstance->getDuration()
        ]);
    }

    /**
     * Avanzar el proceso al siguiente paso
     */
    protected function advanceProcess(ProcessInstance $processInstance, ?WorkflowTask $completedTask = null): void
    {
        $definition = $processInstance->definition;
        $transitions = $definition->getTransitionsFrom($processInstance->current_state);

        if (empty($transitions)) {
            // No hay transiciones, el proceso podría haber terminado
            return;
        }

        // Por simplicidad, tomamos la primera transición válida
        // En un sistema más complejo, aquí evaluaríamos condiciones
        $transition = $transitions[0];

        $this->transitionTo($processInstance, $transition['to']);
    }

    /**
     * Hacer transición a un nuevo estado
     */
    protected function transitionTo(ProcessInstance $processInstance, string $newState): void
    {
        $oldState = $processInstance->current_state;
        $processInstance->transitionTo($newState);

        Log::info('Process state transition', [
            'process_id' => $processInstance->id,
            'from' => $oldState,
            'to' => $newState
        ]);

        // Ejecutar el nuevo estado
        $this->executeCurrentState($processInstance);
    }

    /**
     * Evaluar una condición usando Expression Language
     */
    protected function evaluateCondition(string $expression, array $variables): bool
    {
        try {
            return (bool) $this->expressionLanguage->evaluate($expression, $variables);
        } catch (\Exception $e) {
            Log::error('Expression evaluation failed', [
                'expression' => $expression,
                'variables' => $variables,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Resolver el asignado de una tarea
     */
    protected function resolveAssignee(array $stepDefinition, ProcessInstance $processInstance): ?int
    {
        // Si hay un assignee_id específico en la definición
        if (isset($stepDefinition['assignee_id'])) {
            return $stepDefinition['assignee_id'];
        }

        // Si hay una expresión para resolver el assignee
        if (isset($stepDefinition['assignee_expression'])) {
            $assigneeId = $this->expressionLanguage->evaluate(
                $stepDefinition['assignee_expression'],
                $processInstance->variables
            );
            return is_numeric($assigneeId) ? (int) $assigneeId : null;
        }

        // Para user tasks con grupos, no asignamos a un usuario específico
        return null;
    }

    /**
     * Calcular la fecha de vencimiento de una tarea
     */
    protected function calculateDueDate(array $stepDefinition): ?\Carbon\Carbon
    {
        if (isset($stepDefinition['due_date'])) {
            return \Carbon\Carbon::parse($stepDefinition['due_date']);
        }

        if (isset($stepDefinition['due_days'])) {
            return now()->addDays($stepDefinition['due_days']);
        }

        if (isset($stepDefinition['due_hours'])) {
            return now()->addHours($stepDefinition['due_hours']);
        }

        if (isset($stepDefinition['due_minutes'])) {
            return now()->addMinutes($stepDefinition['due_minutes']);
        }

        // Usar timeout por defecto de la configuración
        $defaultTimeout = config('workflow.default_task_timeout', 1440); // 24 horas
        return now()->addMinutes($defaultTimeout);
    }
}
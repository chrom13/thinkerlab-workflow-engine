<?php

namespace Thinkerlab\WorkflowEngine\Services;

use Thinkerlab\WorkflowEngine\Models\WorkflowTask;
use Thinkerlab\WorkflowEngine\Models\ProcessInstance;

class TaskManager
{
    public function createTask(ProcessInstance $processInstance, array $taskData): WorkflowTask
    {
        return WorkflowTask::create([
            'process_instance_id' => $processInstance->id,
            'task_key' => $taskData['key'],
            'name' => $taskData['name'],
            'description' => $taskData['description'] ?? null,
            'type' => $taskData['type'],
            'assignee_id' => $taskData['assignee_id'] ?? null,
            'assignee_groups' => $taskData['assignee_groups'] ?? null,
            'candidates' => $taskData['candidates'] ?? null,
            'form_schema' => $taskData['form_schema'] ?? null,
            'task_data' => $taskData['task_data'] ?? null,
            'due_date' => $taskData['due_date'] ?? null,
            'priority' => $taskData['priority'] ?? 50,
            'status' => 'pending'
        ]);
    }

    public function completeTask(WorkflowTask $task, array $outputData = [], $completedBy = null): bool
    {
        $task->update([
            'status' => 'completed',
            'completed_at' => now(),
            'completed_by' => $completedBy,
            'output_data' => $outputData
        ]);

        return true;
    }

    public function assignTask(WorkflowTask $task, $userId): bool
    {
        return $task->update([
            'assignee_id' => $userId,
            'status' => 'in_progress',
            'started_at' => now()
        ]);
    }

    public function getPendingTasks($userId = null)
    {
        $query = WorkflowTask::where('status', 'pending');
        
        if ($userId) {
            $query->where('assignee_id', $userId);
        }
        
        return $query->get();
    }
}
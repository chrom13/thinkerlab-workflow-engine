<?php

namespace Thinkerlab\WorkflowEngine\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Thinkerlab\WorkflowEngine\Models\WorkflowTask;

class TaskCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public WorkflowTask $task
    ) {}
}
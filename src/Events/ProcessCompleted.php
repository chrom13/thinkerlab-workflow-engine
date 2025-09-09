<?php

namespace Thinkerlab\WorkflowEngine\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Thinkerlab\WorkflowEngine\Models\ProcessInstance;

class ProcessCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public ProcessInstance $processInstance
    ) {}
}
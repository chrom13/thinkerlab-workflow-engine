<?php

namespace Thinkerlab\WorkflowEngine\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Thinkerlab\WorkflowEngine\Models\ProcessInstance;

class ProcessStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public ProcessInstance $processInstance
    ) {}
}
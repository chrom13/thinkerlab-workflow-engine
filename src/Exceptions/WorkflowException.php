<?php

namespace Thinkerlab\WorkflowEngine\Exceptions;

use Exception;

class WorkflowException extends Exception
{
    public static function processNotFound($processId): self
    {
        return new static("Process with ID {$processId} not found");
    }

    public static function taskNotFound($taskId): self
    {
        return new static("Task with ID {$taskId} not found");
    }

    public static function invalidTransition($from, $to): self
    {
        return new static("Invalid transition from '{$from}' to '{$to}'");
    }

    public static function processDefinitionInvalid($reason = null): self
    {
        $message = "Process definition is invalid";
        if ($reason) {
            $message .= ": {$reason}";
        }
        return new static($message);
    }

    public static function taskExecutionFailed($taskId, $reason = null): self
    {
        $message = "Task {$taskId} execution failed";
        if ($reason) {
            $message .= ": {$reason}";
        }
        return new static($message);
    }
}
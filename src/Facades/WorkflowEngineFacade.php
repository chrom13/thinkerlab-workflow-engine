<?php

namespace Thinkerlab\WorkflowEngine\Facades;

use Illuminate\Support\Facades\Facade;

class WorkflowEngineFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \Thinkerlab\WorkflowEngine\Services\WorkflowEngine::class;
    }
}
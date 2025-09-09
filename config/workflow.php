<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Settings
    |--------------------------------------------------------------------------
    */
    'default_task_timeout' => env('WORKFLOW_DEFAULT_TIMEOUT', 1440), // 24 horas en minutos
    'max_parallel_tasks' => env('WORKFLOW_MAX_PARALLEL_TASKS', 10),
    'enable_audit_log' => env('WORKFLOW_ENABLE_AUDIT', true),

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    */
    'database' => [
        'connection' => env('WORKFLOW_DB_CONNECTION', null),
        'table_prefix' => env('WORKFLOW_TABLE_PREFIX', 'workflow_'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Task Types and Handlers
    |--------------------------------------------------------------------------
    */
    'task_handlers' => [
        'user_task' => \Thinkerlab\WorkflowEngine\Handlers\UserTaskHandler::class,
        'service_task' => \Thinkerlab\WorkflowEngine\Handlers\ServiceTaskHandler::class,
        'script_task' => \Thinkerlab\WorkflowEngine\Handlers\ScriptTaskHandler::class,
        'exclusive_gateway' => \Thinkerlab\WorkflowEngine\Handlers\ExclusiveGatewayHandler::class,
        'parallel_gateway' => \Thinkerlab\WorkflowEngine\Handlers\ParallelGatewayHandler::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Expression Language
    |--------------------------------------------------------------------------
    */
    'expression_language' => [
        'enabled' => true,
        'cache' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    */
    'events' => [
        'process_started' => \Thinkerlab\WorkflowEngine\Events\ProcessStarted::class,
        'process_completed' => \Thinkerlab\WorkflowEngine\Events\ProcessCompleted::class,
        'task_created' => \Thinkerlab\WorkflowEngine\Events\TaskCreated::class,
        'task_completed' => \Thinkerlab\WorkflowEngine\Events\TaskCompleted::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    */
    'user_model' => env('WORKFLOW_USER_MODEL', \App\Models\User::class),

    /*
    |--------------------------------------------------------------------------
    | Web Interface
    |--------------------------------------------------------------------------
    */
    'web_interface' => [
        'enabled' => env('WORKFLOW_WEB_ENABLED', true),
        'route_prefix' => 'workflow',
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */
    'api' => [
        'enabled' => env('WORKFLOW_API_ENABLED', true),
        'route_prefix' => 'api/workflow',
        'middleware' => ['api', 'auth:sanctum'],
    ],
];
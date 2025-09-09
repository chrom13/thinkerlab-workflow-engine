# Laravel Workflow Engine

Enterprise-grade workflow engine for Laravel applications.

## Installation

Install the package via Composer:

```bash
composer require thinkerlab/laravel-workflow-engine
```

## Publish and run migrations:

```bash
php artisan vendor:publish --tag="workflow-migrations"
php artisan migrate
```

## Publish configuration:

```bash
php artisan vendor:publish --tag="workflow-config"
```

## Quick Start

```php
use Thinkerlab\WorkflowEngine\Models\ProcessDefinition;
use Thinkerlab\WorkflowEngine\Services\WorkflowEngine;

// Create a simple workflow
$definition = ProcessDefinition::create([
    'name' => 'Simple Approval',
    'key' => 'approval',
    'definition' => [
        'steps' => [
            ['key' => 'submit', 'name' => 'Submit Request', 'type' => 'user_task'],
            ['key' => 'review', 'name' => 'Review Request', 'type' => 'user_task'],
            ['key' => 'decision', 'name' => 'Make Decision', 'type' => 'exclusive_gateway']
        ],
        'transitions' => [
            ['from' => 'submit', 'to' => 'review'],
            ['from' => 'review', 'to' => 'decision']
        ]
    ]
]);

// Start a workflow instance
$engine = app(WorkflowEngine::class);
$instance = $engine->startProcess($definition->key, [
    'requester' => auth()->id(),
    'data' => ['amount' => 1000]
]);
```

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
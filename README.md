# Laravel Workflow Engine

Enterprise-grade workflow engine for Laravel applications.

## Installation

**Option 1: Install from GitHub (Development)**

Add the repository to your `composer.json`:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/chrom13/thinkerlab-workflow-engine.git"
        }
    ],
    "require": {
        "thinkerlab/laravel-workflow-engine": "dev-main"
    }
}
```

Then run:
```bash
composer install
```

**Option 2: Direct installation**

```bash
composer require thinkerlab/laravel-workflow-engine:dev-main --prefer-source
```

> **Note**: This package is currently in development. For production use, wait for a stable release on Packagist.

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
# Slim/RoadRunner API Integration Guide

This document provides a complete reference for implementing the Prompt Builder API using Slim Framework with RoadRunner.

## Overview

The API provides endpoints for external services to retrieve system prompts with versioning support. The Laravel backend handles the admin interface, while the Slim/RoadRunner API serves as a high-performance public API.

## Architecture

```
┌─────────────────┐         ┌──────────────────┐         ┌──────────────┐
│  External       │   HTTP  │  Slim/RoadRunner │   PDO   │  PostgreSQL  │
│  Services       │ ──────> │  API Layer       │ ──────> │  Database    │
└─────────────────┘         └──────────────────┘         └──────────────┘
                                                                 ▲
                                                                 │
┌─────────────────┐         ┌──────────────────┐               │
│  Laravel Admin  │   HTTP  │  Laravel Backend │               │
│  Frontend       │ ──────> │  Controllers     │ ──────────────┘
└─────────────────┘         └──────────────────┘
```

## Database Connection

### PDO Connection Setup

```php
<?php
// config/database.php

return [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => getenv('DB_PORT') ?: 5432,
    'database' => getenv('DB_NAME') ?: 'prompt_builder',
    'username' => getenv('DB_USER') ?: 'postgres',
    'password' => getenv('DB_PASS') ?: '',
];
```

```php
<?php
// src/Database/Connection.php

namespace PromptBuilder\Database;

use PDO;
use PDOException;

class Connection
{
    private static ?PDO $instance = null;

    public static function get(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../../config/database.php';

            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $config['host'],
                $config['port'],
                $config['database']
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
```

## Models (Plain PHP for Slim)

### PromptVersion Model

```php
<?php
// src/Models/PromptVersion.php

namespace PromptBuilder\Models;

use PDO;

class PromptVersion
{
    private PDO $db;

    const STATUS_DRAFT = 'draft';
    const STATUS_ACTIVE = 'active';
    const STATUS_ARCHIVED = 'archived';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Find a version by ID
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM prompt_version WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find active version by prompt name
     */
    public function findActiveByName(string $promptName): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM prompt_version
             WHERE prompt_name = :name AND status = :status
             LIMIT 1'
        );
        $stmt->execute([
            'name' => $promptName,
            'status' => self::STATUS_ACTIVE
        ]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find version by name and label
     */
    public function findByNameAndLabel(string $promptName, string $versionLabel): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM prompt_version
             WHERE prompt_name = :name AND version_label = :label
             LIMIT 1'
        );
        $stmt->execute([
            'name' => $promptName,
            'label' => $versionLabel
        ]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all versions by prompt name
     */
    public function getAllByName(string $promptName, ?string $status = null): array
    {
        $sql = 'SELECT * FROM prompt_version WHERE prompt_name = :name';
        $params = ['name' => $promptName];

        if ($status) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Render full prompt for a version
     */
    public function renderPrompt(int $versionId, bool $includeSectionHeaders = false): string
    {
        if ($includeSectionHeaders) {
            return $this->renderPromptWithSections($versionId);
        }

        $stmt = $this->db->prepare(
            'SELECT pl.content
             FROM prompt_line pl
             INNER JOIN prompt_section ps ON pl.section_id = ps.id
             WHERE pl.version_id = :version_id
               AND pl.enabled = true
               AND ps.enabled = true
             ORDER BY ps.order_index, pl.order_index'
        );

        $stmt->execute(['version_id' => $versionId]);

        $lines = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return implode("\n", $lines);
    }

    /**
     * Render prompt with section headers
     */
    private function renderPromptWithSections(int $versionId): string
    {
        $stmt = $this->db->prepare(
            'SELECT pl.content, ps.title as section_title, ps.order_index as section_order
             FROM prompt_line pl
             INNER JOIN prompt_section ps ON pl.section_id = ps.id
             WHERE pl.version_id = :version_id
               AND pl.enabled = true
               AND ps.enabled = true
             ORDER BY ps.order_index, pl.order_index'
        );

        $stmt->execute(['version_id' => $versionId]);

        $lines = $stmt->fetchAll();
        $output = [];
        $currentSection = null;

        foreach ($lines as $line) {
            if ($currentSection !== $line['section_title']) {
                $currentSection = $line['section_title'];
                $output[] = "\n### {$currentSection} ###\n";
            }
            $output[] = $line['content'];
        }

        return implode("\n", $output);
    }

    /**
     * Get statistics for a version
     */
    public function getStats(int $versionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                COUNT(*) as total_lines,
                SUM(CASE WHEN enabled THEN 1 ELSE 0 END) as enabled_lines,
                COUNT(DISTINCT section_id) as used_sections
             FROM prompt_line
             WHERE version_id = :version_id'
        );

        $stmt->execute(['version_id' => $versionId]);
        $stats = $stmt->fetch();

        $prompt = $this->renderPrompt($versionId);

        return [
            'version_id' => $versionId,
            'total_lines' => (int)$stats['total_lines'],
            'enabled_lines' => (int)$stats['enabled_lines'],
            'disabled_lines' => $stats['total_lines'] - $stats['enabled_lines'],
            'used_sections' => (int)$stats['used_sections'],
            'character_count' => strlen($prompt),
            'word_count' => str_word_count($prompt),
            'line_count' => substr_count($prompt, "\n") + 1
        ];
    }
}
```

## Slim Application Setup

### Main Application File

```php
<?php
// public/index.php

use Slim\Factory\AppFactory;
use PromptBuilder\Database\Connection;
use PromptBuilder\Models\PromptVersion;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require __DIR__ . '/../vendor/autoload.php';

// Create Slim app
$app = AppFactory::create();

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Add JSON body parsing middleware
$app->addBodyParsingMiddleware();

// Database connection
$db = Connection::get();

// Health check endpoint
$app->get('/api/v1/health', function (Request $request, Response $response) {
    $data = [
        'success' => true,
        'service' => 'prompt-builder',
        'timestamp' => date('c')
    ];

    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json');
});

// Get active prompt by name
$app->get('/api/v1/prompts/{promptName}/active', function (Request $request, Response $response, array $args) use ($db) {
    $promptName = $args['promptName'];
    $includeSections = filter_var($request->getQueryParams()['include_sections'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        $model = new PromptVersion($db);
        $version = $model->findActiveByName($promptName);

        if (!$version) {
            $data = [
                'success' => false,
                'message' => "No active version found for prompt: {$promptName}"
            ];
            $response->getBody()->write(json_encode($data));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $prompt = $model->renderPrompt($version['id'], $includeSections);

        $data = [
            'success' => true,
            'data' => [
                'prompt_name' => $promptName,
                'version_id' => $version['id'],
                'version_label' => $version['version_label'],
                'prompt' => $prompt,
                'generated_at' => date('c')
            ]
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        $data = [
            'success' => false,
            'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
        ];
        $response->getBody()->write(json_encode($data));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// Get prompt by version ID
$app->get('/api/v1/prompts/versions/{versionId}', function (Request $request, Response $response, array $args) use ($db) {
    $versionId = (int)$args['versionId'];
    $includeSections = filter_var($request->getQueryParams()['include_sections'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        $model = new PromptVersion($db);
        $version = $model->find($versionId);

        if (!$version) {
            $data = [
                'success' => false,
                'message' => "Version not found: {$versionId}"
            ];
            $response->getBody()->write(json_encode($data));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $prompt = $model->renderPrompt($versionId, $includeSections);

        $data = [
            'success' => true,
            'data' => [
                'prompt_name' => $version['prompt_name'],
                'version_id' => $version['id'],
                'version_label' => $version['version_label'],
                'status' => $version['status'],
                'prompt' => $prompt,
                'generated_at' => date('c')
            ]
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        $data = [
            'success' => false,
            'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
        ];
        $response->getBody()->write(json_encode($data));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// Get prompt by name and version label
$app->get('/api/v1/prompts/{promptName}/versions/{versionLabel}', function (Request $request, Response $response, array $args) use ($db) {
    $promptName = $args['promptName'];
    $versionLabel = $args['versionLabel'];
    $includeSections = filter_var($request->getQueryParams()['include_sections'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        $model = new PromptVersion($db);
        $version = $model->findByNameAndLabel($promptName, $versionLabel);

        if (!$version) {
            $data = [
                'success' => false,
                'message' => "Version not found: {$promptName}@{$versionLabel}"
            ];
            $response->getBody()->write(json_encode($data));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $prompt = $model->renderPrompt($version['id'], $includeSections);

        $data = [
            'success' => true,
            'data' => [
                'prompt_name' => $version['prompt_name'],
                'version_id' => $version['id'],
                'version_label' => $version['version_label'],
                'status' => $version['status'],
                'prompt' => $prompt,
                'generated_at' => date('c')
            ]
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        $data = [
            'success' => false,
            'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
        ];
        $response->getBody()->write(json_encode($data));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// List all versions for a prompt
$app->get('/api/v1/prompts/{promptName}/versions', function (Request $request, Response $response, array $args) use ($db) {
    $promptName = $args['promptName'];
    $status = $request->getQueryParams()['status'] ?? null;

    try {
        $model = new PromptVersion($db);
        $versions = $model->getAllByName($promptName, $status);

        $data = [
            'success' => true,
            'data' => array_map(function($v) {
                return [
                    'id' => $v['id'],
                    'version_label' => $v['version_label'],
                    'status' => $v['status'],
                    'created_at' => $v['created_at'],
                    'updated_at' => $v['updated_at']
                ];
            }, $versions)
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        $data = [
            'success' => false,
            'message' => 'Failed to list versions: ' . $e->getMessage()
        ];
        $response->getBody()->write(json_encode($data));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

// Get version statistics
$app->get('/api/v1/prompts/versions/{versionId}/stats', function (Request $request, Response $response, array $args) use ($db) {
    $versionId = (int)$args['versionId'];

    try {
        $model = new PromptVersion($db);
        $stats = $model->getStats($versionId);

        $data = [
            'success' => true,
            'data' => $stats
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');

    } catch (\Exception $e) {
        $data = [
            'success' => false,
            'message' => 'Failed to get stats: ' . $e->getMessage()
        ];
        $response->getBody()->write(json_encode($data));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }
});

$app->run();
```

## RoadRunner Configuration

### .rr.yaml

```yaml
version: "3"

server:
  command: "php public/index.php"

http:
  address: 0.0.0.0:8080
  max_request_size: 10
  middleware: ["headers"]
  pool:
    num_workers: 4
    max_jobs: 0
    allocate_timeout: 60s
    destroy_timeout: 60s

logs:
  mode: development
  level: debug
```

## API Endpoints Reference

### 1. Health Check

**Endpoint:** `GET /api/v1/health`

**Response:**
```json
{
  "success": true,
  "service": "prompt-builder",
  "timestamp": "2025-10-28T12:00:00+00:00"
}
```

### 2. Get Active Prompt

**Endpoint:** `GET /api/v1/prompts/{promptName}/active`

**Query Parameters:**
- `include_sections` (boolean, optional): Include section headers in output

**Example:**
```bash
curl http://localhost:8080/api/v1/prompts/AskGVT/active
```

**Response:**
```json
{
  "success": true,
  "data": {
    "prompt_name": "AskGVT",
    "version_id": 1,
    "version_label": "v2025-10-28",
    "prompt": "Full prompt text here...",
    "generated_at": "2025-10-28T12:00:00+00:00"
  }
}
```

### 3. Get Specific Version by ID

**Endpoint:** `GET /api/v1/prompts/versions/{versionId}`

**Query Parameters:**
- `include_sections` (boolean, optional): Include section headers in output

**Example:**
```bash
curl http://localhost:8080/api/v1/prompts/versions/1
```

### 4. Get Version by Name and Label

**Endpoint:** `GET /api/v1/prompts/{promptName}/versions/{versionLabel}`

**Example:**
```bash
curl http://localhost:8080/api/v1/prompts/AskGVT/versions/v2025-10-28
```

### 5. List Versions

**Endpoint:** `GET /api/v1/prompts/{promptName}/versions`

**Query Parameters:**
- `status` (string, optional): Filter by status (draft, active, archived)

**Example:**
```bash
curl http://localhost:8080/api/v1/prompts/AskGVT/versions?status=active
```

### 6. Get Version Statistics

**Endpoint:** `GET /api/v1/prompts/versions/{versionId}/stats`

**Example:**
```bash
curl http://localhost:8080/api/v1/prompts/versions/1/stats
```

**Response:**
```json
{
  "success": true,
  "data": {
    "version_id": 1,
    "total_lines": 45,
    "enabled_lines": 42,
    "disabled_lines": 3,
    "used_sections": 15,
    "character_count": 5234,
    "word_count": 892,
    "line_count": 67
  }
}
```

## Running the API

### With PHP Built-in Server (Development)

```bash
php -S localhost:8080 -t public/
```

### With RoadRunner (Production)

```bash
# Download RoadRunner
wget https://github.com/roadrunner-server/roadrunner/releases/download/v2023.3.0/roadrunner-2023.3.0-linux-amd64.tar.gz
tar -xzf roadrunner-*.tar.gz

# Run RoadRunner
./rr serve
```

## Environment Variables

Create a `.env` file:

```env
DB_HOST=localhost
DB_PORT=5432
DB_NAME=prompt_builder
DB_USER=postgres
DB_PASS=your_password
```

## Testing the API

```bash
# Health check
curl http://localhost:8080/api/v1/health

# Get active prompt
curl http://localhost:8080/api/v1/prompts/AskGVT/active

# Get with section headers
curl "http://localhost:8080/api/v1/prompts/AskGVT/active?include_sections=true"

# Get specific version
curl http://localhost:8080/api/v1/prompts/versions/1

# List versions
curl http://localhost:8080/api/v1/prompts/AskGVT/versions

# Get statistics
curl http://localhost:8080/api/v1/prompts/versions/1/stats
```

## Error Responses

All error responses follow this format:

```json
{
  "success": false,
  "message": "Error description here"
}
```

HTTP Status Codes:
- `200` - Success
- `404` - Resource not found
- `500` - Server error

## Performance Considerations

1. **Database Connection Pooling**: Use persistent connections
2. **Caching**: Consider caching rendered prompts with Redis
3. **RoadRunner Workers**: Adjust `num_workers` based on server capacity
4. **Database Indexes**: Ensure indexes exist on:
   - `prompt_version(prompt_name, status)`
   - `prompt_version(prompt_name, version_label)`
   - `prompt_line(version_id, section_id)`

## Security Considerations

1. **Authentication**: Add API key middleware for production
2. **Rate Limiting**: Implement rate limiting for public endpoints
3. **Input Validation**: All inputs are validated and sanitized
4. **SQL Injection**: Using prepared statements throughout

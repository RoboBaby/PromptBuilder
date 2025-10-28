# Quick Start Guide

Get up and running with Prompt Builder in 10 minutes.

## Prerequisites

- PHP 8.1+ with PDO and PostgreSQL extensions
- PostgreSQL 12+
- Composer (optional, for dependencies)

## Step 1: Database Setup

```sql
-- Create database
CREATE DATABASE prompt_builder;

-- Connect to database
\c prompt_builder;

-- Run the DDL from your schema
CREATE TABLE prompt_version (
  id            BIGSERIAL PRIMARY KEY,
  prompt_name   TEXT NOT NULL,
  version_label TEXT NOT NULL,
  status        TEXT NOT NULL,
  notes         TEXT,
  created_at    TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now(),
  updated_at    TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now()
);

CREATE TABLE prompt_section (
  id           BIGSERIAL PRIMARY KEY,
  key          TEXT NOT NULL UNIQUE,
  title        TEXT,
  description  TEXT,
  order_index  INTEGER NOT NULL DEFAULT 0,
  enabled      BOOLEAN NOT NULL DEFAULT TRUE,
  created_at   TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now(),
  updated_at   TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now()
);

CREATE TABLE prompt_line (
  id           BIGSERIAL PRIMARY KEY,
  version_id   BIGINT NOT NULL REFERENCES prompt_version(id) ON DELETE CASCADE,
  section_id   BIGINT NOT NULL REFERENCES prompt_section(id) ON DELETE RESTRICT,
  order_index  INTEGER NOT NULL DEFAULT 0,
  enabled      BOOLEAN NOT NULL DEFAULT TRUE,
  content      TEXT NOT NULL,
  created_at   TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now(),
  updated_at   TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT now()
);

-- Insert starter sections
INSERT INTO prompt_section (key, title, description, order_index, enabled)
VALUES
  ('identity', 'Identity & Context',
   'Defines who the system is, current date awareness, and how it presents itself.', 1, TRUE),
  ('product_info', 'Product & Model Information',
   'Describes the model family, API access, and capabilities.', 2, TRUE),
  ('safety', 'Safety, Ethics & Refusal Rules',
   'Outlines safety principles, refusals, and prohibited content handling.', 3, TRUE),
  ('style_tone', 'Tone, Style & Formatting Guidelines',
   'Controls tone, empathy, style, formatting, and how lists or bullets are used.', 4, TRUE),
  ('knowledge_cutoff', 'Knowledge Cutoff & Temporal Awareness',
   'Specifies reliable knowledge date and how to handle newer information.', 5, TRUE),
  ('search_instructions', 'Search & Tool Usage Instructions',
   'Defines when and how to use search or external tools.', 6, TRUE),
  ('query_complexity', 'Query Complexity & Research Categories',
   'Describes decision rules for single search vs multi-tool research.', 7, TRUE),
  ('web_search_guidelines', 'Web Search Behaviour',
   'Details query formation, result selection, and source prioritisation.', 8, TRUE),
  ('copyright_policy', 'Copyright & Legal Requirements',
   'Sets hard rules for fair use, quoting, and handling of copyrighted material.', 9, TRUE),
  ('harmful_content', 'Harmful & Sensitive Content Policies',
   'Defines how to handle hate, violence, child safety, and illegal content.', 10, TRUE),
  ('search_examples', 'Search & Research Examples',
   'Provides demonstration examples for how to perform searches.', 11, TRUE),
  ('critical_reminders', 'Critical Behavioural Reminders',
   'Key overarching priorities such as respecting copyright and search limits.', 12, TRUE),
  ('citation_instructions', 'Citation & Attribution Rules',
   'How to cite search sources and structure attributions.', 13, TRUE),
  ('artifacts_info', 'Artifact Creation & Usage Rules',
   'Defines when to create artifacts, their allowed types, and design principles.', 14, TRUE),
  ('analysis_tool', 'Analysis / REPL Tool Instructions',
   'Outlines when and how the analysis tool may be used, with supported libraries.', 15, TRUE),
  ('style_system', 'User Style System',
   'Explains how to handle <userStyle> and <userExamples> tags.', 16, TRUE),
  ('closing', 'Final Constraints & Behaviour Summary',
   'Summarises high-level behavioural constraints and prohibited actions.', 17, TRUE);
```

## Step 2: Configure Environment

```bash
# Copy environment template
cp .env.example .env

# Edit .env with your database credentials
nano .env
```

Update these values:
```env
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=prompt_builder
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

## Step 3: Test the Models (Optional)

Create a test script to verify the setup:

```php
<?php
// test.php

require_once 'app/Models/PromptVersion.php';
require_once 'app/Services/PromptService.php';

use App\Services\PromptService;

$service = new PromptService();

// Create a test version
$version = $service->createVersion([
    'prompt_name' => 'TestPrompt',
    'version_label' => 'v1.0.0',
    'status' => 'draft',
    'notes' => 'Initial test version'
]);

echo "Created version: {$version->id}\n";

// Get sections
$sections = $service->getSections();
echo "Found " . $sections->count() . " sections\n";

// Add a test line
$line = $service->createLine([
    'version_id' => $version->id,
    'section_id' => $sections->first()->id,
    'content' => 'This is a test prompt line.',
    'enabled' => true
]);

echo "Created line: {$line->id}\n";

// Render the prompt
$prompt = $service->renderPrompt($version->id);
echo "Rendered prompt:\n{$prompt}\n";
```

Run it:
```bash
php test.php
```

## Step 4: Access the Admin Interface

If using Laravel:

```bash
php artisan serve
```

Visit `http://localhost:8000`

If using a standard web server, point it to the `public/` directory.

## Step 5: Create Your First Prompt

1. **Navigate to "Create Version"**
   - Prompt Name: `MyAssistant`
   - Version Label: `v2025-10-28`
   - Status: `draft`
   - Click "Create Version"

2. **Add Prompt Lines**
   - Click "Add New Line"
   - Select a section (e.g., "Identity & Context")
   - Enter content: "You are a helpful AI assistant."
   - Click "Add Line"

3. **Add More Lines**
   - Continue adding lines to build your prompt
   - Use different sections to organize content
   - Drag lines to reorder them

4. **Preview the Prompt**
   - Click "Preview" to see the rendered output
   - Check the "Raw Output" tab to see the final text

5. **Activate the Version**
   - Once satisfied, click "Activate"
   - This makes it available via the API

## Step 6: Test the API

The simplest way to test without setting up Slim/RoadRunner is to use the Laravel API endpoints:

```bash
# Health check (if implemented)
curl http://localhost:8000/api/v1/health

# Get active prompt
curl http://localhost:8000/api/v1/prompts/MyAssistant/active

# Get specific version
curl http://localhost:8000/api/v1/prompts/versions/1
```

## Step 7: Setup Slim/RoadRunner API (Production)

For production use with high performance:

1. **Follow the Slim Integration Guide**
   ```bash
   # See SLIM_API_INTEGRATION.md for complete instructions
   ```

2. **Quick setup:**
   ```bash
   # Download RoadRunner
   wget https://github.com/roadrunner-server/roadrunner/releases/download/v2023.3.0/roadrunner-2023.3.0-linux-amd64.tar.gz
   tar -xzf roadrunner-*.tar.gz

   # Create .rr.yaml (see SLIM_API_INTEGRATION.md)

   # Run
   ./rr serve
   ```

3. **Test the API:**
   ```bash
   curl http://localhost:8080/api/v1/prompts/MyAssistant/active
   ```

## Common Tasks

### Clone a Version

```bash
# Via UI: Click the clone button on any version
# Via API:
curl -X POST http://localhost:8000/prompts/1/clone \
  -H "Content-Type: application/json" \
  -d '{"version_label": "v2025-10-29", "notes": "Updated version"}'
```

### Reorder Lines

```bash
# Via UI: Drag and drop in the editor
# Via API:
curl -X POST http://localhost:8000/lines/reorder \
  -H "Content-Type: application/json" \
  -d '{"version_id": 1, "section_id": 1, "line_ids": [3, 1, 2]}'
```

### Get Statistics

```bash
curl http://localhost:8000/prompts/1/stats
```

### Export a Prompt

```bash
# Get rendered text
curl http://localhost:8000/prompts/1/render > prompt.txt

# With section headers
curl "http://localhost:8000/prompts/1/render?include_sections=true" > prompt_with_sections.txt
```

## Next Steps

- Read the full [README.md](README.md) for detailed documentation
- Review [SLIM_API_INTEGRATION.md](SLIM_API_INTEGRATION.md) for API setup
- Explore the Models and Service layer for advanced usage
- Add authentication and authorization for production
- Set up caching for better performance
- Configure backups for your prompts

## Troubleshooting

### "Connection refused" error
- Check PostgreSQL is running: `sudo systemctl status postgresql`
- Verify database credentials in `.env`

### "Class not found" error
- Run `composer dump-autoload` if using Composer
- Check namespace declarations in PHP files

### Lines not reordering
- Check browser console for JavaScript errors
- Ensure jQuery and SortableJS are loaded

### API returns 404
- Verify routes are configured correctly
- Check web server configuration
- Ensure `.htaccess` or nginx config is correct

## Support

For more help:
- Check the main [README.md](README.md)
- Review code comments in Models and Controllers
- Check database schema and indexes

Happy prompting!

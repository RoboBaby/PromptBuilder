<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PromptApiController;

/*
|--------------------------------------------------------------------------
| API Routes (Public API for External Services)
|--------------------------------------------------------------------------
|
| These routes provide the public API for external services to retrieve prompts.
| This is a reference implementation for the Slim/RoadRunner API.
|
| Base URL: /api/v1
|
*/

Route::prefix('v1')->group(function () {

    // Health check
    Route::get('/health', [PromptApiController::class, 'health']);

    // Get active prompt by name
    // GET /api/v1/prompts/{promptName}/active
    // Query params: include_sections=true|false
    Route::get('/prompts/{promptName}/active', [PromptApiController::class, 'getActivePrompt']);

    // Get specific version by ID
    // GET /api/v1/prompts/versions/{versionId}
    // Query params: include_sections=true|false
    Route::get('/prompts/versions/{versionId}', [PromptApiController::class, 'getPromptByVersion']);

    // Get specific version by prompt name and version label
    // GET /api/v1/prompts/{promptName}/versions/{versionLabel}
    // Query params: include_sections=true|false
    Route::get('/prompts/{promptName}/versions/{versionLabel}', [PromptApiController::class, 'getPromptByVersionLabel']);

    // List all versions for a prompt
    // GET /api/v1/prompts/{promptName}/versions
    // Query params: status=draft|active|archived
    Route::get('/prompts/{promptName}/versions', [PromptApiController::class, 'listVersions']);

    // Get version statistics
    // GET /api/v1/prompts/versions/{versionId}/stats
    Route::get('/prompts/versions/{versionId}/stats', [PromptApiController::class, 'getVersionStats']);
});

/*
|--------------------------------------------------------------------------
| Example API Requests
|--------------------------------------------------------------------------
|
| 1. Get active prompt:
|    GET /api/v1/prompts/AskGVT/active
|
| 2. Get active prompt with section headers:
|    GET /api/v1/prompts/AskGVT/active?include_sections=true
|
| 3. Get specific version by ID:
|    GET /api/v1/prompts/versions/123
|
| 4. Get specific version by label:
|    GET /api/v1/prompts/AskGVT/versions/v2025-10-28
|
| 5. List all versions:
|    GET /api/v1/prompts/AskGVT/versions
|
| 6. List only active versions:
|    GET /api/v1/prompts/AskGVT/versions?status=active
|
| 7. Get version stats:
|    GET /api/v1/prompts/versions/123/stats
|
*/

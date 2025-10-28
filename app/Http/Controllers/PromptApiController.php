<?php

namespace App\Http\Controllers;

use App\Services\PromptService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * PromptApiController
 *
 * Public API endpoints for external services to retrieve prompts
 * This controller serves as a reference for the Slim/RoadRunner implementation
 */
class PromptApiController extends Controller
{
    protected PromptService $promptService;

    public function __construct(PromptService $promptService)
    {
        $this->promptService = $promptService;
    }

    /**
     * Get the active prompt for a given prompt name
     *
     * GET /api/v1/prompts/{promptName}/active
     */
    public function getActivePrompt(string $promptName, Request $request): JsonResponse
    {
        $includeSections = filter_var($request->get('include_sections', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $prompt = $this->promptService->renderActivePrompt($promptName, $includeSections);

            if ($prompt === null) {
                return response()->json([
                    'success' => false,
                    'message' => "No active version found for prompt: {$promptName}"
                ], 404);
            }

            $version = $this->promptService->getActiveVersion($promptName);

            return response()->json([
                'success' => true,
                'data' => [
                    'prompt_name' => $promptName,
                    'version_id' => $version->id,
                    'version_label' => $version->version_label,
                    'prompt' => $prompt,
                    'generated_at' => now()->toIso8601String()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific version of a prompt by version ID
     *
     * GET /api/v1/prompts/versions/{versionId}
     */
    public function getPromptByVersion(int $versionId, Request $request): JsonResponse
    {
        $includeSections = filter_var($request->get('include_sections', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $version = $this->promptService->getVersion($versionId);

            if (!$version) {
                return response()->json([
                    'success' => false,
                    'message' => "Version not found: {$versionId}"
                ], 404);
            }

            $prompt = $this->promptService->renderPrompt($versionId, $includeSections);

            return response()->json([
                'success' => true,
                'data' => [
                    'prompt_name' => $version->prompt_name,
                    'version_id' => $version->id,
                    'version_label' => $version->version_label,
                    'status' => $version->status,
                    'prompt' => $prompt,
                    'generated_at' => now()->toIso8601String()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific version of a prompt by prompt name and version label
     *
     * GET /api/v1/prompts/{promptName}/versions/{versionLabel}
     */
    public function getPromptByVersionLabel(string $promptName, string $versionLabel, Request $request): JsonResponse
    {
        $includeSections = filter_var($request->get('include_sections', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $versions = $this->promptService->getVersions($promptName);
            $version = $versions->firstWhere('version_label', $versionLabel);

            if (!$version) {
                return response()->json([
                    'success' => false,
                    'message' => "Version not found: {$promptName}@{$versionLabel}"
                ], 404);
            }

            $prompt = $this->promptService->renderPrompt($version->id, $includeSections);

            return response()->json([
                'success' => true,
                'data' => [
                    'prompt_name' => $version->prompt_name,
                    'version_id' => $version->id,
                    'version_label' => $version->version_label,
                    'status' => $version->status,
                    'prompt' => $prompt,
                    'generated_at' => now()->toIso8601String()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve prompt: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * List all versions for a prompt
     *
     * GET /api/v1/prompts/{promptName}/versions
     */
    public function listVersions(string $promptName, Request $request): JsonResponse
    {
        $status = $request->get('status');

        try {
            $versions = $this->promptService->getVersions($promptName, $status);

            return response()->json([
                'success' => true,
                'data' => $versions->map(function ($version) {
                    return [
                        'id' => $version->id,
                        'version_label' => $version->version_label,
                        'status' => $version->status,
                        'created_at' => $version->created_at->toIso8601String(),
                        'updated_at' => $version->updated_at->toIso8601String()
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to list versions: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics for a version
     *
     * GET /api/v1/prompts/versions/{versionId}/stats
     */
    public function getVersionStats(int $versionId): JsonResponse
    {
        try {
            $stats = $this->promptService->getVersionStats($versionId);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get stats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check endpoint
     *
     * GET /api/v1/health
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'service' => 'prompt-builder',
            'timestamp' => now()->toIso8601String()
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\PromptService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * PromptVersionController
 *
 * Handles CRUD operations for prompt versions
 */
class PromptVersionController extends Controller
{
    protected PromptService $promptService;

    public function __construct(PromptService $promptService)
    {
        $this->promptService = $promptService;
    }

    /**
     * Display a list of all versions
     */
    public function index(Request $request): View
    {
        $promptName = $request->get('prompt_name');
        $status = $request->get('status');

        $versions = $this->promptService->getVersions($promptName, $status);

        return view('prompts.index', compact('versions'));
    }

    /**
     * Show the form for creating a new version
     */
    public function create(): View
    {
        return view('prompts.create');
    }

    /**
     * Store a newly created version
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt_name' => 'required|string|max:255',
            'version_label' => 'required|string|max:255',
            'status' => 'required|in:draft,active,archived',
            'notes' => 'nullable|string'
        ]);

        try {
            $version = $this->promptService->createVersion($validated);

            return response()->json([
                'success' => true,
                'message' => 'Version created successfully',
                'data' => $version
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create version: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified version
     */
    public function show(int $id): View
    {
        $version = $this->promptService->getVersion($id);

        if (!$version) {
            abort(404, 'Version not found');
        }

        $sections = $this->promptService->getSections();
        $groupedLines = $this->promptService->getLinesGroupedBySection($id);
        $stats = $this->promptService->getVersionStats($id);

        return view('prompts.show', compact('version', 'sections', 'groupedLines', 'stats'));
    }

    /**
     * Show the form for editing the specified version
     */
    public function edit(int $id): View
    {
        $version = $this->promptService->getVersion($id);

        if (!$version) {
            abort(404, 'Version not found');
        }

        $sections = $this->promptService->getSections();
        $groupedLines = $this->promptService->getLinesGroupedBySection($id);

        return view('prompts.edit', compact('version', 'sections', 'groupedLines'));
    }

    /**
     * Update the specified version
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'prompt_name' => 'sometimes|string|max:255',
            'version_label' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:draft,active,archived',
            'notes' => 'nullable|string'
        ]);

        try {
            $this->promptService->updateVersion($id, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Version updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update version: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified version
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->promptService->deleteVersion($id);

            return response()->json([
                'success' => true,
                'message' => 'Version deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete version: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Clone a version
     */
    public function clone(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'version_label' => 'required|string|max:255',
            'notes' => 'nullable|string'
        ]);

        try {
            $newVersion = $this->promptService->cloneVersion(
                $id,
                $validated['version_label'],
                $validated['notes'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Version cloned successfully',
                'data' => $newVersion
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clone version: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Activate a version
     */
    public function activate(int $id): JsonResponse
    {
        try {
            $this->promptService->activateVersion($id, true);

            return response()->json([
                'success' => true,
                'message' => 'Version activated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to activate version: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Render the full prompt
     */
    public function render(int $id, Request $request): JsonResponse
    {
        $includeSectionHeaders = $request->get('include_sections', false);

        try {
            $prompt = $this->promptService->renderPrompt($id, $includeSectionHeaders);

            return response()->json([
                'success' => true,
                'data' => [
                    'prompt' => $prompt
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to render prompt: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get version statistics
     */
    public function stats(int $id): JsonResponse
    {
        try {
            $stats = $this->promptService->getVersionStats($id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get stats: ' . $e->getMessage()
            ], 400);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\PromptService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * PromptSectionController
 *
 * Handles CRUD operations for prompt sections
 */
class PromptSectionController extends Controller
{
    protected PromptService $promptService;

    public function __construct(PromptService $promptService)
    {
        $this->promptService = $promptService;
    }

    /**
     * Display a list of all sections
     */
    public function index(Request $request): JsonResponse
    {
        $enabledOnly = $request->get('enabled_only', false);

        try {
            $sections = $this->promptService->getSections($enabledOnly);

            return response()->json([
                'success' => true,
                'data' => $sections
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get sections: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Store a newly created section
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|unique:prompt_section,key|max:255',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'order_index' => 'nullable|integer',
            'enabled' => 'nullable|boolean'
        ]);

        try {
            $section = $this->promptService->createSection($validated);

            return response()->json([
                'success' => true,
                'message' => 'Section created successfully',
                'data' => $section
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create section: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified section
     */
    public function show(int $id): JsonResponse
    {
        try {
            $section = $this->promptService->getSection($id);

            if (!$section) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $section
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get section: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update the specified section
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'sometimes|string|max:255|unique:prompt_section,key,' . $id,
            'title' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'order_index' => 'sometimes|integer',
            'enabled' => 'sometimes|boolean'
        ]);

        try {
            $this->promptService->updateSection($id, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Section updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update section: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified section
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->promptService->deleteSection($id);

            return response()->json([
                'success' => true,
                'message' => 'Section deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete section: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Reorder sections
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'section_ids' => 'required|array',
            'section_ids.*' => 'integer|exists:prompt_section,id'
        ]);

        try {
            $this->promptService->reorderSections($validated['section_ids']);

            return response()->json([
                'success' => true,
                'message' => 'Sections reordered successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reorder sections: ' . $e->getMessage()
            ], 400);
        }
    }
}

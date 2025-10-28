<?php

namespace App\Http\Controllers;

use App\Services\PromptService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * PromptLineController
 *
 * Handles CRUD operations for individual prompt lines
 */
class PromptLineController extends Controller
{
    protected PromptService $promptService;

    public function __construct(PromptService $promptService)
    {
        $this->promptService = $promptService;
    }

    /**
     * Get all lines for a version, optionally filtered by section
     */
    public function index(Request $request): JsonResponse
    {
        $versionId = $request->get('version_id');
        $sectionId = $request->get('section_id');

        if (!$versionId) {
            return response()->json([
                'success' => false,
                'message' => 'version_id is required'
            ], 400);
        }

        try {
            $lines = $this->promptService->getLines($versionId, $sectionId);

            return response()->json([
                'success' => true,
                'data' => $lines
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get lines: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get lines grouped by section
     */
    public function grouped(int $versionId): JsonResponse
    {
        try {
            $grouped = $this->promptService->getLinesGroupedBySection($versionId);

            return response()->json([
                'success' => true,
                'data' => $grouped
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get grouped lines: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Store a newly created line
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'version_id' => 'required|integer|exists:prompt_version,id',
            'section_id' => 'required|integer|exists:prompt_section,id',
            'content' => 'required|string',
            'order_index' => 'nullable|integer',
            'enabled' => 'nullable|boolean'
        ]);

        try {
            $line = $this->promptService->createLine($validated);

            return response()->json([
                'success' => true,
                'message' => 'Line created successfully',
                'data' => $line
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create line: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified line
     */
    public function show(int $id): JsonResponse
    {
        try {
            $line = $this->promptService->getLine($id);

            if (!$line) {
                return response()->json([
                    'success' => false,
                    'message' => 'Line not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $line
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get line: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update the specified line
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'sometimes|string',
            'section_id' => 'sometimes|integer|exists:prompt_section,id',
            'order_index' => 'sometimes|integer',
            'enabled' => 'sometimes|boolean'
        ]);

        try {
            $this->promptService->updateLine($id, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Line updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update line: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified line
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->promptService->deleteLine($id);

            return response()->json([
                'success' => true,
                'message' => 'Line deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete line: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Reorder lines within a section
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'version_id' => 'required|integer|exists:prompt_version,id',
            'section_id' => 'required|integer|exists:prompt_section,id',
            'line_ids' => 'required|array',
            'line_ids.*' => 'integer|exists:prompt_line,id'
        ]);

        try {
            $this->promptService->reorderLines(
                $validated['version_id'],
                $validated['section_id'],
                $validated['line_ids']
            );

            return response()->json([
                'success' => true,
                'message' => 'Lines reordered successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reorder lines: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Move a line to a different section
     */
    public function moveToSection(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'section_id' => 'required|integer|exists:prompt_section,id'
        ]);

        try {
            $this->promptService->moveLineToSection($id, $validated['section_id']);

            return response()->json([
                'success' => true,
                'message' => 'Line moved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to move line: ' . $e->getMessage()
            ], 400);
        }
    }
}

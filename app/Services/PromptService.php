<?php

namespace App\Services;

use App\Models\PromptVersion;
use App\Models\PromptSection;
use App\Models\PromptLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PromptService
 *
 * Business logic for managing prompts, versions, sections, and lines
 */
class PromptService
{
    /**
     * Get all versions with optional filtering
     */
    public function getVersions(?string $promptName = null, ?string $status = null): Collection
    {
        $query = PromptVersion::query();

        if ($promptName) {
            $query->where('prompt_name', $promptName);
        }

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get a specific version by ID
     */
    public function getVersion(int $versionId): ?PromptVersion
    {
        return PromptVersion::find($versionId);
    }

    /**
     * Get the active version for a prompt name
     */
    public function getActiveVersion(string $promptName): ?PromptVersion
    {
        return PromptVersion::where('prompt_name', $promptName)
                           ->where('status', PromptVersion::STATUS_ACTIVE)
                           ->first();
    }

    /**
     * Create a new version
     */
    public function createVersion(array $data): PromptVersion
    {
        if (!PromptVersion::isValidStatus($data['status'])) {
            throw new \InvalidArgumentException("Invalid status: {$data['status']}");
        }

        return PromptVersion::create($data);
    }

    /**
     * Update a version
     */
    public function updateVersion(int $versionId, array $data): bool
    {
        $version = PromptVersion::findOrFail($versionId);

        if (isset($data['status']) && !PromptVersion::isValidStatus($data['status'])) {
            throw new \InvalidArgumentException("Invalid status: {$data['status']}");
        }

        return $version->update($data);
    }

    /**
     * Delete a version (cascades to lines)
     */
    public function deleteVersion(int $versionId): bool
    {
        $version = PromptVersion::findOrFail($versionId);
        return $version->delete();
    }

    /**
     * Clone a version
     */
    public function cloneVersion(int $versionId, string $newVersionLabel, ?string $notes = null): PromptVersion
    {
        $version = PromptVersion::findOrFail($versionId);
        return $version->cloneVersion($newVersionLabel, $notes);
    }

    /**
     * Set version status to active (and optionally deactivate others)
     */
    public function activateVersion(int $versionId, bool $deactivateOthers = true): bool
    {
        return DB::transaction(function () use ($versionId, $deactivateOthers) {
            $version = PromptVersion::findOrFail($versionId);

            if ($deactivateOthers) {
                // Deactivate other versions with the same prompt_name
                PromptVersion::where('prompt_name', $version->prompt_name)
                            ->where('status', PromptVersion::STATUS_ACTIVE)
                            ->update(['status' => PromptVersion::STATUS_ARCHIVED]);
            }

            $version->status = PromptVersion::STATUS_ACTIVE;
            return $version->save();
        });
    }

    /**
     * Get all sections
     */
    public function getSections(bool $enabledOnly = false): Collection
    {
        $query = PromptSection::query()->orderBy('order_index');

        if ($enabledOnly) {
            $query->where('enabled', true);
        }

        return $query->get();
    }

    /**
     * Get a specific section
     */
    public function getSection(int $sectionId): ?PromptSection
    {
        return PromptSection::find($sectionId);
    }

    /**
     * Create a new section
     */
    public function createSection(array $data): PromptSection
    {
        if (!isset($data['order_index'])) {
            $data['order_index'] = PromptSection::getNextOrderIndex();
        }

        return PromptSection::create($data);
    }

    /**
     * Update a section
     */
    public function updateSection(int $sectionId, array $data): bool
    {
        $section = PromptSection::findOrFail($sectionId);
        return $section->update($data);
    }

    /**
     * Delete a section (only if no lines reference it)
     */
    public function deleteSection(int $sectionId): bool
    {
        $section = PromptSection::findOrFail($sectionId);

        if ($section->lines()->count() > 0) {
            throw new \RuntimeException("Cannot delete section with existing lines");
        }

        return $section->delete();
    }

    /**
     * Reorder sections
     */
    public function reorderSections(array $orderedIds): bool
    {
        return PromptSection::reorder($orderedIds);
    }

    /**
     * Get lines for a version, optionally filtered by section
     */
    public function getLines(int $versionId, ?int $sectionId = null): Collection
    {
        $query = PromptLine::where('version_id', $versionId)
                          ->with('section')
                          ->orderBy('order_index');

        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        return $query->get();
    }

    /**
     * Get lines grouped by section for a version
     */
    public function getLinesGroupedBySection(int $versionId): array
    {
        $sections = $this->getSections(false);
        $grouped = [];

        foreach ($sections as $section) {
            $lines = PromptLine::where('version_id', $versionId)
                              ->where('section_id', $section->id)
                              ->orderBy('order_index')
                              ->get();

            $grouped[] = [
                'section' => $section,
                'lines' => $lines
            ];
        }

        return $grouped;
    }

    /**
     * Get a specific line
     */
    public function getLine(int $lineId): ?PromptLine
    {
        return PromptLine::with('section', 'version')->find($lineId);
    }

    /**
     * Create a new line
     */
    public function createLine(array $data): PromptLine
    {
        if (!isset($data['order_index'])) {
            $data['order_index'] = PromptLine::getNextOrderIndex(
                $data['version_id'],
                $data['section_id']
            );
        }

        return PromptLine::create($data);
    }

    /**
     * Update a line
     */
    public function updateLine(int $lineId, array $data): bool
    {
        $line = PromptLine::findOrFail($lineId);
        return $line->update($data);
    }

    /**
     * Delete a line
     */
    public function deleteLine(int $lineId): bool
    {
        $line = PromptLine::findOrFail($lineId);
        return $line->delete();
    }

    /**
     * Reorder lines within a section
     */
    public function reorderLines(int $versionId, int $sectionId, array $orderedIds): bool
    {
        return PromptLine::reorder($versionId, $sectionId, $orderedIds);
    }

    /**
     * Move line to a different section
     */
    public function moveLineToSection(int $lineId, int $newSectionId): bool
    {
        $line = PromptLine::findOrFail($lineId);
        return $line->moveToSection($newSectionId);
    }

    /**
     * Render the full prompt for a version
     */
    public function renderPrompt(int $versionId, bool $includeSectionHeaders = false): string
    {
        $version = PromptVersion::findOrFail($versionId);

        if ($includeSectionHeaders) {
            return $version->renderPromptWithSections();
        }

        return $version->renderPrompt();
    }

    /**
     * Render the active prompt for a given prompt name
     */
    public function renderActivePrompt(string $promptName, bool $includeSectionHeaders = false): ?string
    {
        $version = $this->getActiveVersion($promptName);

        if (!$version) {
            return null;
        }

        if ($includeSectionHeaders) {
            return $version->renderPromptWithSections();
        }

        return $version->renderPrompt();
    }

    /**
     * Get statistics for a version
     */
    public function getVersionStats(int $versionId): array
    {
        $version = PromptVersion::findOrFail($versionId);

        $totalLines = $version->lines()->count();
        $enabledLines = $version->lines()->where('enabled', true)->count();
        $totalSections = PromptSection::count();
        $usedSections = $version->lines()
                               ->select('section_id')
                               ->distinct()
                               ->count();

        $renderedPrompt = $version->renderPrompt();

        return [
            'version_id' => $versionId,
            'total_lines' => $totalLines,
            'enabled_lines' => $enabledLines,
            'disabled_lines' => $totalLines - $enabledLines,
            'total_sections' => $totalSections,
            'used_sections' => $usedSections,
            'character_count' => strlen($renderedPrompt),
            'word_count' => str_word_count($renderedPrompt),
            'line_count' => substr_count($renderedPrompt, "\n") + 1
        ];
    }
}

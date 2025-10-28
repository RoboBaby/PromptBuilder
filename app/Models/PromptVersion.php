<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PromptVersion Model
 *
 * Represents a version of a system prompt with status tracking
 *
 * @property int $id
 * @property string $prompt_name
 * @property string $version_label
 * @property string $status - 'draft' | 'active' | 'archived'
 * @property string|null $notes
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class PromptVersion extends Model
{
    protected $table = 'prompt_version';

    const STATUS_DRAFT = 'draft';
    const STATUS_ACTIVE = 'active';
    const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'prompt_name',
        'version_label',
        'status',
        'notes'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all prompt lines for this version
     */
    public function lines()
    {
        return $this->hasMany(PromptLine::class, 'version_id')
                    ->orderBy('order_index');
    }

    /**
     * Get lines grouped by section
     */
    public function linesBySection()
    {
        return $this->hasMany(PromptLine::class, 'version_id')
                    ->join('prompt_section', 'prompt_line.section_id', '=', 'prompt_section.id')
                    ->orderBy('prompt_section.order_index')
                    ->orderBy('prompt_line.order_index')
                    ->select('prompt_line.*', 'prompt_section.key as section_key', 'prompt_section.title as section_title');
    }

    /**
     * Get enabled lines only
     */
    public function enabledLines()
    {
        return $this->hasMany(PromptLine::class, 'version_id')
                    ->where('prompt_line.enabled', true)
                    ->join('prompt_section', 'prompt_line.section_id', '=', 'prompt_section.id')
                    ->where('prompt_section.enabled', true)
                    ->orderBy('prompt_section.order_index')
                    ->orderBy('prompt_line.order_index')
                    ->select('prompt_line.*');
    }

    /**
     * Render the full prompt as text
     */
    public function renderPrompt(): string
    {
        $lines = $this->enabledLines()->get();

        return $lines->pluck('content')->implode("\n");
    }

    /**
     * Render the full prompt with section headers
     */
    public function renderPromptWithSections(): string
    {
        $lines = $this->hasMany(PromptLine::class, 'version_id')
                      ->where('prompt_line.enabled', true)
                      ->join('prompt_section', 'prompt_line.section_id', '=', 'prompt_section.id')
                      ->where('prompt_section.enabled', true)
                      ->orderBy('prompt_section.order_index')
                      ->orderBy('prompt_line.order_index')
                      ->select('prompt_line.*', 'prompt_section.title as section_title', 'prompt_section.order_index as section_order')
                      ->get();

        $output = [];
        $currentSection = null;

        foreach ($lines as $line) {
            if ($currentSection !== $line->section_title) {
                $currentSection = $line->section_title;
                $output[] = "\n### {$currentSection} ###\n";
            }
            $output[] = $line->content;
        }

        return implode("\n", $output);
    }

    /**
     * Clone this version to create a new draft
     */
    public function cloneVersion(string $newVersionLabel, ?string $notes = null): self
    {
        $newVersion = self::create([
            'prompt_name' => $this->prompt_name,
            'version_label' => $newVersionLabel,
            'status' => self::STATUS_DRAFT,
            'notes' => $notes ?? "Cloned from {$this->version_label}"
        ]);

        // Copy all lines
        foreach ($this->lines as $line) {
            $newVersion->lines()->create([
                'section_id' => $line->section_id,
                'order_index' => $line->order_index,
                'enabled' => $line->enabled,
                'content' => $line->content
            ]);
        }

        return $newVersion;
    }

    /**
     * Validate status value
     */
    public static function isValidStatus(string $status): bool
    {
        return in_array($status, [self::STATUS_DRAFT, self::STATUS_ACTIVE, self::STATUS_ARCHIVED]);
    }

    /**
     * Scope to get only active versions
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to get only draft versions
     */
    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    /**
     * Scope to filter by prompt name
     */
    public function scopeByPromptName($query, string $promptName)
    {
        return $query->where('prompt_name', $promptName);
    }
}

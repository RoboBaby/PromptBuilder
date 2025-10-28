<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PromptLine Model
 *
 * Represents an individual line of content within a prompt version
 *
 * @property int $id
 * @property int $version_id
 * @property int $section_id
 * @property int $order_index
 * @property bool $enabled
 * @property string $content
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class PromptLine extends Model
{
    protected $table = 'prompt_line';

    protected $fillable = [
        'version_id',
        'section_id',
        'order_index',
        'enabled',
        'content'
    ];

    protected $casts = [
        'version_id' => 'integer',
        'section_id' => 'integer',
        'order_index' => 'integer',
        'enabled' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the version this line belongs to
     */
    public function version()
    {
        return $this->belongsTo(PromptVersion::class, 'version_id');
    }

    /**
     * Get the section this line belongs to
     */
    public function section()
    {
        return $this->belongsTo(PromptSection::class, 'section_id');
    }

    /**
     * Scope to get only enabled lines
     */
    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }

    /**
     * Scope to order by index
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }

    /**
     * Scope to filter by version
     */
    public function scopeForVersion($query, int $versionId)
    {
        return $query->where('version_id', $versionId);
    }

    /**
     * Scope to filter by section
     */
    public function scopeForSection($query, int $sectionId)
    {
        return $query->where('section_id', $sectionId);
    }

    /**
     * Get the next available order index for a version and section
     */
    public static function getNextOrderIndex(int $versionId, int $sectionId): int
    {
        return (self::where('version_id', $versionId)
                   ->where('section_id', $sectionId)
                   ->max('order_index') ?? 0) + 1;
    }

    /**
     * Reorder lines within a version and section
     */
    public static function reorder(int $versionId, int $sectionId, array $orderedIds): bool
    {
        foreach ($orderedIds as $index => $id) {
            self::where('id', $id)
                ->where('version_id', $versionId)
                ->where('section_id', $sectionId)
                ->update(['order_index' => $index]);
        }
        return true;
    }

    /**
     * Duplicate this line to another version
     */
    public function duplicateToVersion(int $targetVersionId): self
    {
        return self::create([
            'version_id' => $targetVersionId,
            'section_id' => $this->section_id,
            'order_index' => self::getNextOrderIndex($targetVersionId, $this->section_id),
            'enabled' => $this->enabled,
            'content' => $this->content
        ]);
    }

    /**
     * Move line to a different section
     */
    public function moveToSection(int $newSectionId): bool
    {
        $this->section_id = $newSectionId;
        $this->order_index = self::getNextOrderIndex($this->version_id, $newSectionId);
        return $this->save();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * PromptSection Model
 *
 * Represents a section category for organizing prompt lines
 *
 * @property int $id
 * @property string $key - Unique identifier (e.g. 'safety', 'identity')
 * @property string|null $title
 * @property string|null $description
 * @property int $order_index
 * @property bool $enabled
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class PromptSection extends Model
{
    protected $table = 'prompt_section';

    protected $fillable = [
        'key',
        'title',
        'description',
        'order_index',
        'enabled'
    ];

    protected $casts = [
        'order_index' => 'integer',
        'enabled' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all prompt lines in this section
     */
    public function lines()
    {
        return $this->hasMany(PromptLine::class, 'section_id')
                    ->orderBy('order_index');
    }

    /**
     * Get all enabled lines in this section
     */
    public function enabledLines()
    {
        return $this->hasMany(PromptLine::class, 'section_id')
                    ->where('enabled', true)
                    ->orderBy('order_index');
    }

    /**
     * Get lines for a specific version
     */
    public function linesForVersion(int $versionId)
    {
        return $this->hasMany(PromptLine::class, 'section_id')
                    ->where('version_id', $versionId)
                    ->orderBy('order_index');
    }

    /**
     * Scope to get only enabled sections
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
     * Get the next available order index
     */
    public static function getNextOrderIndex(): int
    {
        return (self::max('order_index') ?? 0) + 1;
    }

    /**
     * Reorder sections
     */
    public static function reorder(array $orderedIds): bool
    {
        foreach ($orderedIds as $index => $id) {
            self::where('id', $id)->update(['order_index' => $index]);
        }
        return true;
    }
}

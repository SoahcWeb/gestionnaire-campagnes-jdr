<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $image_path
 * @property array{mode: string, default_path?: string, description?: string, style?: string|null}|null $image_settings
 */
class Quest extends Model
{
    protected $fillable = ['campaign_id', 'title', 'summary', 'status', 'details', 'image_settings', 'image_path', 'ai_generated', 'ai_image_generated'];

    protected $casts = ['details' => 'array', 'image_settings' => 'array', 'ai_generated' => 'boolean', 'ai_image_generated' => 'boolean'];

    public static function defaultImagePath(string $theme): string
    {
        $artwork = Campaign::artworkForTheme($theme);

        return "/images/campaigns/quests/quest-default-{$artwork}-1024x600.webp";
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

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
    protected $fillable = ['campaign_id', 'title', 'summary', 'status', 'details', 'image_settings', 'image_path'];

    protected $casts = ['details' => 'array', 'image_settings' => 'array'];

    /** @return non-empty-list<string> */
    public static function defaultImagePaths(string $theme): array
    {
        if ($theme === 'starwars') {
            return ['/images/campaigns/places/place-default-starwars-1024x600.webp'];
        }

        $artwork = match ($theme) {
            'dnd' => 'dnd5e',
            'cthulhu', 'vampire' => $theme,
            default => null,
        };

        if ($artwork === null) {
            return ['/images/dashboard/parchment-dashboard-bg.png'];
        }

        $base = '/images/campaigns/quests/default-quest-'.$artwork;

        return [$base.'.png', $base.'-2.png', $base.'-3.png'];
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $created_by
 * @property string $name
 * @property string|null $context
 * @property string|null $description
 * @property string|null $game_type
 * @property string $status
 * @property string|null $frame
 * @property array<string, mixed>|null $settings
 * @property string|null $map_path
 * @property-read CampaignMembership $pivot
 */
#[Fillable(['created_by', 'name', 'context', 'description', 'game_type', 'status', 'frame', 'settings', 'map_path'])]
class Campaign extends Model
{
    protected $casts = ['settings' => 'array'];

    public const FRAMES = ['royal', 'forest', 'mountain', 'nautical'];

    public const GAME_SYSTEMS = [
        'Dungeons & Dragons 5e' => 'dnd',
        'L’Appel de Cthulhu' => 'cthulhu',
        'Vampire : la Mascarade' => 'vampire',
    ];

    public function gameTheme(): string
    {
        if ($this->game_type === 'AD&D') {
            return self::GAME_SYSTEMS['Dungeons & Dragons 5e'];
        }

        return self::GAME_SYSTEMS[$this->game_type] ?? 'classic';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this, CampaignMembership>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(CampaignMembership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Quest, $this>
     */
    public function quests(): HasMany
    {
        return $this->hasMany(Quest::class);
    }

    /** @return HasMany<CampaignPlace, $this> */
    public function places(): HasMany
    {
        return $this->hasMany(CampaignPlace::class);
    }

    /** @return HasMany<CampaignNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(CampaignNote::class);
    }

    /**
     * @return HasMany<Character, $this>
     */
    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }

    /**
     * @return HasMany<GameSession, $this>
     */
    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }
}

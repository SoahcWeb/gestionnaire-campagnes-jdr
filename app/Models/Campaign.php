<?php

namespace App\Models;

use App\Enums\CampaignRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $created_by
 * @property bool $ai_generated
 * @property bool $ai_image_generated
 * @property string $name
 * @property string|null $context
 * @property string|null $description
 * @property string|null $game_type
 * @property string|null $frame
 * @property array<string, mixed>|null $settings
 * @property string|null $map_path
 * @property-read CampaignMembership $pivot
 * @property-read Carbon|null $next_session_at
 * @property-read int|null $players_count
 */
#[Fillable(['created_by', 'name', 'context', 'description', 'game_type', 'frame', 'settings', 'map_path', 'ai_generated', 'ai_image_generated'])]
class Campaign extends Model
{
    protected $casts = ['settings' => 'array', 'ai_generated' => 'boolean', 'ai_image_generated' => 'boolean'];

    public const FRAMES = ['royal', 'forest', 'mountain', 'nautical'];

    public const GAME_SYSTEMS = [
        'Dungeons & Dragons 5e' => 'dnd',
        'L’Appel de Cthulhu' => 'cthulhu',
        'Vampire : la Mascarade' => 'vampire',
        'Star Wars' => 'starwars',
        'AD&D' => 'dnd',
    ];

    private const ILLUSTRATED_FRAMES = [
        'AD&D' => ['suffix' => 'adnd', 'frames' => ['mountain', 'nautical', 'royal']],
        'Star Wars' => ['suffix' => 'starwars', 'frames' => ['forest', 'mountain', 'royal']],
        'Vampire : la Mascarade' => ['suffix' => 'vampire', 'frames' => ['forest', 'mountain', 'royal']],
        'L’Appel de Cthulhu' => ['suffix' => 'cthulhu', 'frames' => ['forest', 'mountain', 'royal']],
    ];

    public function gameTheme(): string
    {
        return self::GAME_SYSTEMS[$this->game_type] ?? 'classic';
    }

    public static function artworkForTheme(string $theme): string
    {
        return match ($theme) {
            'cthulhu', 'vampire', 'starwars' => $theme,
            default => 'dnd5e',
        };
    }

    public function defaultImagePath(): string
    {
        $artwork = self::artworkForTheme($this->gameTheme());

        return "/images/campaigns/campaign-default-{$artwork}-1024x600.webp";
    }

    public function mapImageUrl(): ?string
    {
        return $this->map_path && Storage::disk('local')->exists($this->map_path)
            ? route('campaigns.map', ['campaign' => $this, 'v' => sha1($this->map_path)], false)
            : null;
    }

    /**
     * @return array<string, array{suffix: string, frames: list<string>}>
     */
    public static function illustratedFrames(): array
    {
        return self::ILLUSTRATED_FRAMES;
    }

    public static function randomFrame(?string $gameType): string
    {
        $frames = self::framesFor($gameType);

        return $frames[array_rand($frames)];
    }

    /** @return list<string> */
    public static function framesFor(mixed $gameType): array
    {
        return is_string($gameType)
            ? self::ILLUSTRATED_FRAMES[$gameType]['frames'] ?? self::FRAMES
            : self::FRAMES;
    }

    public function illustratedFramePath(): ?string
    {
        $style = self::ILLUSTRATED_FRAMES[$this->game_type] ?? null;

        if ($style === null || ! in_array($this->frame, $style['frames'], true)) {
            return null;
        }

        return "/images/dashboard/campaign-frames/campaign-frame-{$this->frame}-{$style['suffix']}.png";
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
            ->withPivotValue('pending', false)
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this, CampaignMembership> */
    public function gameMasters(): BelongsToMany
    {
        return $this->members()->wherePivot('role', CampaignRole::GameMaster->value);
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

    /** @return list<string> */
    public function mediaPaths(): array
    {
        return array_values(array_filter([
            $this->map_path,
            ...$this->quests()->whereNotNull('image_path')->pluck('image_path')->all(),
            ...$this->places()->whereNotNull('image_path')->pluck('image_path')->all(),
        ]));
    }
}

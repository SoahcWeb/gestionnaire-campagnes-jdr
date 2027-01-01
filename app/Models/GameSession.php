<?php

namespace App\Models;

use App\Enums\GameSessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameSession extends Model
{
    protected $table = 'game_sessions';

    protected $fillable = [
        'campaign_id', 'played_at', 'ends_at', 'timezone', 'title', 'number',
        'status', 'type', 'location', 'description', 'notes', 'participant_count',
    ];

    protected $casts = [
        'played_at' => 'datetime',
        'ends_at' => 'datetime',
        'status' => GameSessionStatus::class,
        'number' => 'integer',
        'participant_count' => 'integer',
    ];

    public function effectiveStatus(): GameSessionStatus
    {
        return $this->status ?? ($this->played_at->isFuture()
            ? GameSessionStatus::Planned
            : GameSessionStatus::Completed);
    }

    public function localStart(): CarbonInterface
    {
        return $this->played_at->copy()->setTimezone($this->timezone ?? config('app.timezone'));
    }

    public function localEnd(): ?CarbonInterface
    {
        return $this->ends_at?->copy()->setTimezone($this->timezone ?? config('app.timezone'));
    }

    /**
     * @param  Builder<GameSession>  $query
     * @return Builder<GameSession>
     */
    public function scopeUpcoming(Builder $query, bool $includeTentative = true): Builder
    {
        $statuses = [GameSessionStatus::Planned, GameSessionStatus::Confirmed];
        if ($includeTentative) {
            $statuses[] = GameSessionStatus::Tentative;
        }

        return $query->where('played_at', '>', now())->where(fn (Builder $query) => $query
            ->whereNull('status')
            ->orWhereIn('status', $statuses));
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

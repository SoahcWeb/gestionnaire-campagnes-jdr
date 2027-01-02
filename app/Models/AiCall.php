<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $campaign_id
 * @property string $kind
 * @property string $provider
 * @property string|null $upstream_provider
 * @property string $model
 * @property Carbon $started_at
 * @property Carbon|null $dispatched_at
 * @property Carbon|null $reconciled_at
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property string|null $cost
 * @property string $currency
 * @property int|null $duration_ms
 * @property string $status
 * @property string|null $error_category
 * @property int $credits
 * @property string $credit_month
 */
class AiCall extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'campaign_id', 'kind', 'provider', 'upstream_provider', 'model',
        'started_at', 'input_tokens', 'output_tokens', 'cost', 'currency',
        'duration_ms', 'status', 'error_category', 'credits', 'credit_month',
    ];

    protected $casts = ['started_at' => 'datetime', 'dispatched_at' => 'datetime', 'reconciled_at' => 'datetime', 'cost' => 'decimal:12'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

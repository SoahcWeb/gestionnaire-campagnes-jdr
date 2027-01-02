<?php

namespace App\Services;

use App\Models\AiCall;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class AiCredits
{
    public const STALE_MINUTES = 10;

    public static function month(): string
    {
        return now('UTC')->startOfMonth()->toDateString();
    }

    public function reserve(int $userId, ?int $campaignId, string $kind, string $model, string $rate): AiCall
    {
        $credits = Config::integer("ai-credits.rates.$rate");

        return DB::transaction(function () use ($userId, $campaignId, $kind, $model, $credits): AiCall {
            $user = $this->lockUser($userId);
            $month = self::month();
            $quota = Config::integer("ai-credits.quotas.$user->ai_plan");
            DB::table('ai_credit_months')->insertOrIgnore(['user_id' => $userId, 'month' => $month, 'used' => 0]);

            $updated = DB::table('ai_credit_months')
                ->where(['user_id' => $userId, 'month' => $month])
                ->where('used', '<=', $quota - $credits)
                ->increment('used', $credits);
            abort_unless($updated === 1, 429, 'Crédits IA insuffisants pour cette génération. Vous pouvez continuer en mode manuel.');

            return AiCall::query()->create([
                'user_id' => $userId,
                'campaign_id' => $campaignId,
                'kind' => $kind,
                'provider' => 'OpenRouter',
                'model' => $model,
                'currency' => 'USD',
                'started_at' => now('UTC'),
                'status' => 'pending',
                'credits' => $credits,
                'credit_month' => $month,
            ]);
        }, 3);
    }

    /** @param array<string, int|string|null> $metrics */
    public function settle(AiCall $call, array $metrics, ?string $category): void
    {
        $this->finish($call, [
            ...$metrics,
            'status' => $category === null ? 'succeeded' : 'failed',
            'error_category' => $category,
        ], refund: $category !== null);
    }

    public function markDispatched(AiCall $call): bool
    {
        return AiCall::query()->whereKey($call->id)->where('status', 'pending')
            ->whereNull('dispatched_at')->update(['dispatched_at' => now('UTC')]) === 1;
    }

    public function releaseUnsent(): int
    {
        $released = 0;
        AiCall::query()->where('status', 'pending')->whereNull('dispatched_at')
            ->where('started_at', '<=', now('UTC')->subMinutes(self::STALE_MINUTES))
            ->chunkById(100, function ($calls) use (&$released): void {
                foreach ($calls as $call) {
                    if ($this->finish($call, [
                        'status' => 'failed',
                        'error_category' => 'interrupted_before_dispatch',
                        'reconciled_at' => now('UTC'),
                        'reconciliation' => 'refund',
                    ], refund: true, dispatched: false)) {
                        $released++;
                    }
                }
            });

        return $released;
    }

    public function reconcileDispatched(AiCall $call, bool $refund): bool
    {
        return $this->finish($call, [
            'status' => 'reconciled',
            'error_category' => 'interrupted_after_dispatch',
            'reconciled_at' => now('UTC'),
            'reconciliation' => $refund ? 'refund' : 'keep',
        ], refund: $refund, dispatched: true);
    }

    /** @param array<string, mixed> $values */
    private function finish(AiCall $call, array $values, bool $refund, ?bool $dispatched = null): bool
    {
        return DB::transaction(function () use ($call, $values, $refund, $dispatched): bool {
            $query = AiCall::query()->whereKey($call->id)->where('status', 'pending');
            if ($dispatched === true) {
                $query->where('dispatched_at', '<=', now('UTC')->subMinutes(self::STALE_MINUTES));
            } elseif ($dispatched === false) {
                $query->whereNull('dispatched_at');
            }
            $updated = $query->update($values);
            if ($updated === 1 && $refund && $call->user_id !== null) {
                DB::table('ai_credit_months')->where([
                    'user_id' => $call->user_id,
                    'month' => $call->credit_month,
                ])->decrement('used', $call->credits);
            }

            return $updated === 1;
        }, 3);
    }

    public function changePlan(User $target, User $administrator, string $plan): void
    {
        DB::transaction(function () use ($target, $administrator, $plan): void {
            $user = $this->lockUser($target->id);
            if ($user->ai_plan === $plan) {
                return;
            }

            DB::table('ai_plan_changes')->insert([
                'administrator_id' => $administrator->id,
                'user_id' => $user->id,
                'from_plan' => $user->ai_plan,
                'to_plan' => $plan,
                'changed_at' => now('UTC'),
            ]);
            $user->forceFill(['ai_plan' => $plan])->save();
        }, 3);
    }

    private function lockUser(int $id): User
    {
        // A write acquires the database lock before the plan is read, including on SQLite.
        DB::table('users')->where('id', $id)->update(['ai_plan' => DB::raw('ai_plan')]);

        return User::query()->findOrFail($id);
    }
}

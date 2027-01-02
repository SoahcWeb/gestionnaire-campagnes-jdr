<?php

namespace App\Services;

use App\Models\AiCall;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class AiCredits
{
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
        DB::transaction(function () use ($call, $metrics, $category): void {
            // Repeat settlements cannot release a reservation twice.
            $updated = AiCall::query()->whereKey($call->id)->where('status', 'pending')->update([
                ...$metrics,
                'status' => $category === null ? 'succeeded' : 'failed',
                'error_category' => $category,
            ]);
            if ($updated === 1 && $category !== null && $call->user_id !== null) {
                DB::table('ai_credit_months')->where([
                    'user_id' => $call->user_id,
                    'month' => $call->credit_month,
                ])->decrement('used', $call->credits);
            }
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

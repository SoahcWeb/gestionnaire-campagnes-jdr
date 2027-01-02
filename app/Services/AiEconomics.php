<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Config;

class AiEconomics
{
    /** @return array<string, mixed> */
    public function report(Builder $period): array
    {
        $calls = (clone $period)->where('provider', 'OpenRouter')->where('currency', 'USD')
            ->whereIn('status', ['succeeded', 'failed', 'reconciled'])
            ->where(fn (Builder $query) => $query->whereNull('error_category')
                ->orWhere('error_category', '!=', 'interrupted_before_dispatch'));

        $byKind = (clone $calls)->selectRaw('kind, count(*) as attempts, count(cost) as measured, avg(cost) as average_usd')
            ->groupBy('kind')->orderBy('kind')->get();
        $sample = $calls->selectRaw("
            count(*) - count(cost) as unknown_costs,
            count(case when status = 'succeeded' and cost is not null then 1 end) as measured_successes,
            sum(case when status = 'succeeded' or reconciliation = 'keep' then credits else 0 end) as charged_credits,
            sum(cost) as known_cost
        ")->first();
        $measured = (int) ($sample->measured_successes ?? 0);
        $unknown = (int) ($sample->unknown_costs ?? 0);
        $charged = (int) ($sample->charged_credits ?? 0);
        $minimum = Config::integer('ai-operations.minimum_measured_successes');
        $knownCost = $sample->known_cost ?? null;
        $unitUsd = $measured >= $minimum && $unknown === 0 && $charged > 0 && is_numeric($knownCost)
            ? (float) $knownCost / $charged
            : null;
        $rate = config('ai-operations.usd_to_eur');
        $usdToEur = is_numeric($rate) && is_finite((float) $rate) && $rate > 0 ? (float) $rate : null;
        $plans = [];
        foreach (array_keys(Config::array('ai-credits.quotas')) as $plan) {
            $quota = Config::integer("ai-credits.quotas.$plan");
            $price = Config::integer("ai-credits.pricesEurCents.$plan") / 100;
            $costUsd = $unitUsd === null ? null : $unitUsd * $quota;
            $costEur = $costUsd === null || $usdToEur === null ? null : $costUsd * $usdToEur;
            $margin = $costEur !== null && $price > 0 ? $price - $costEur : null;
            $plans[] = [
                'plan' => $plan,
                'quota' => $quota,
                'price_eur' => $price,
                'cost_usd' => $costUsd,
                'cost_eur' => $costEur,
                'margin_eur' => $margin,
                'margin_percent' => $margin === null ? null : $margin / $price * 100,
            ];
        }

        return [
            'by_kind' => $byKind,
            'plans' => $plans,
            'measured_successes' => $measured,
            'unknown_costs' => $unknown,
            'minimum_successes' => $minimum,
            'usd_to_eur' => $usdToEur,
            'estimated_usd_per_credit' => $unitUsd,
        ];
    }
}

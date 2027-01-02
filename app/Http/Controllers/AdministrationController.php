<?php

namespace App\Http\Controllers;

use App\Models\AiCall;
use App\Models\Campaign;
use App\Models\User;
use App\Services\AiCredits;
use App\Services\AiDemo;
use App\Services\AiEconomics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdministrationController extends Controller
{
    public function __invoke(Request $request, AiEconomics $economics): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'model' => ['nullable', 'string', 'max:160'],
            'tab' => ['nullable', Rule::in(['usage', 'pricing', 'accounts', 'simulations'])],
            'account_search' => ['nullable', 'string', 'max:120'],
        ]);
        $end = Carbon::parse($filters['to'] ?? today('UTC'), 'UTC')->startOfDay();
        $start = Carbon::parse($filters['from'] ?? $end->copy()->subDays(29), 'UTC')->startOfDay();
        $model = $filters['model'] ?? null;
        $calls = DB::table('ai_calls')
            ->where('started_at', '>=', $start)->where('started_at', '<', $end->copy()->addDay())
            ->when($model !== null, fn ($query) => $query->where('model', $model));
        $aggregates = '
            count(*) as calls, sum(cost) as known_cost, count(*) - count(cost) as unknown_costs,
            sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens,
            count(*) - count(input_tokens) as unknown_input_tokens,
            count(*) - count(output_tokens) as unknown_output_tokens,
            count(case when status = \'succeeded\' then 1 end) as succeeded,
            count(case when status = \'failed\' then 1 end) as failed,
            count(case when status = \'reconciled\' then 1 end) as reconciled,
            count(case when status = \'pending\' then 1 end) as pending
        ';
        $month = AiCredits::month();
        $quotas = Config::array('ai-credits.quotas');
        $accountSearch = trim($filters['account_search'] ?? '');
        $accountPattern = '%'.strtr(mb_strtolower($accountSearch), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return Inertia::render('Administration/Index', [
            'usersCount' => User::query()->count(),
            'administratorsCount' => User::query()->where('is_admin', true)->count(),
            'campaignsCount' => Campaign::query()->count(),
            'demo' => AiDemo::enabled() ? [
                'scenario' => $request->session()->get('ai_demo_scenario'),
            ] : null,
            'economics' => $economics->report($calls),
            'filters' => ['from' => $start->toDateString(), 'to' => $end->toDateString(), 'model' => $model],
            'tab' => $filters['tab'] ?? 'usage',
            'accountSearch' => $accountSearch,
            'models' => AiCall::query()->select('model')->distinct()->orderBy('model')->pluck('model'),
            'totals' => (clone $calls)->selectRaw($aggregates)->first(),
            'byDay' => (clone $calls)->selectRaw('date(started_at) as day, '.$aggregates)
                ->groupByRaw('date(started_at)')->orderByDesc('day')->paginate(15, pageName: 'days')->withQueryString(),
            'byUser' => (clone $calls)->leftJoin('users', 'users.id', '=', 'ai_calls.user_id')
                ->selectRaw('ai_calls.user_id, users.name, '.$aggregates)
                ->groupBy('ai_calls.user_id', 'users.name')->orderByRaw('case when count(cost) = 0 then 1 else 0 end')
                ->orderByDesc('known_cost')->orderBy('ai_calls.user_id')
                ->paginate(15, pageName: 'cost_users')->withQueryString(),
            'history' => (clone $calls)->leftJoin('users', 'users.id', '=', 'ai_calls.user_id')
                ->select('ai_calls.*', 'users.name as user_name')
                ->orderByDesc('ai_calls.started_at')->orderByDesc('ai_calls.id')
                ->paginate(20, pageName: 'history')->withQueryString(),
            'creditMonth' => $month,
            'quotas' => $quotas,
            'creditUsers' => DB::table('users')
                ->leftJoin('ai_credit_months', fn ($join) => $join
                    ->on('users.id', '=', 'ai_credit_months.user_id')->where('ai_credit_months.month', $month))
                ->select('users.id', 'users.name', 'users.email', 'users.ai_plan')
                ->selectRaw('coalesce(ai_credit_months.used, 0) as used')
                ->when($accountSearch !== '', fn ($query) => $query->whereRaw(
                    "(lower(users.name) like ? escape '!' or lower(users.email) like ? escape '!')",
                    [$accountPattern, $accountPattern],
                ))
                ->orderBy('users.name')->orderBy('users.id')
                ->paginate(15, pageName: 'credit_users')->withQueryString(),
            'planChanges' => DB::table('ai_plan_changes')
                ->leftJoin('users as actors', 'actors.id', '=', 'ai_plan_changes.administrator_id')
                ->leftJoin('users as recipients', 'recipients.id', '=', 'ai_plan_changes.user_id')
                ->select('ai_plan_changes.id', 'from_plan', 'to_plan', 'changed_at', 'actors.name as administrator', 'recipients.name as recipient')
                ->orderByDesc('ai_plan_changes.id')->paginate(10, pageName: 'plan_changes')->withQueryString(),
        ]);
    }

    public function updateDemo(Request $request): RedirectResponse
    {
        abort_unless(AiDemo::enabled(), 404);
        $data = $request->validate([
            'scenario' => ['nullable', Rule::in(array_keys(AiDemo::SCENARIOS))],
        ]);
        if (isset($data['scenario'])) {
            $request->session()->put('ai_demo_scenario', $data['scenario']);
        } else {
            $request->session()->forget('ai_demo_scenario');
        }

        return back();
    }

    public function updatePlan(Request $request, User $user, AiCredits $credits): RedirectResponse
    {
        $data = $request->validateWithBag('plan-'.$user->id, [
            'plan' => ['required', 'string', Rule::in(array_keys(Config::array('ai-credits.quotas')))],
        ]);
        $credits->changePlan($user, $request->user(), $data['plan']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Palier IA enregistré.']);

        return back();
    }
}

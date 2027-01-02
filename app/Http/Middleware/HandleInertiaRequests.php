<?php

namespace App\Http\Middleware;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\CampaignPlace;
use App\Models\Quest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'capabilities' => [
                    'access_administration' => $user !== null && Gate::forUser($user)->allows('access-administration'),
                    'create_campaign' => $user !== null && Gate::forUser($user)->allows('create', Campaign::class),
                ],
            ],
            'navigationCampaigns' => fn () => $user?->campaigns()
                ->with(['places:id,campaign_id,name', 'quests:id,campaign_id,title,status'])
                ->orderBy('campaigns.name')
                ->orderBy('campaigns.id')
                ->get(['campaigns.id', 'campaigns.name'])
                ->map(fn (Campaign $campaign): array => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'places' => $campaign->places->sortBy('name')->values()
                        ->map(fn (CampaignPlace $place): array => ['id' => $place->getKey(), 'name' => $place->name]),
                    'quests' => $campaign->quests
                        ->filter(fn (Quest $quest): bool => $quest->status === 'saved'
                            || $campaign->pivot->role === CampaignRole::GameMaster->value)
                        ->sortBy('title')->values()
                        ->map(fn (Quest $quest): array => ['id' => $quest->getKey(), 'name' => $quest->title]),
                ]) ?? [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

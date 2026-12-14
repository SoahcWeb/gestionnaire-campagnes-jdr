<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CampaignMemberController extends Controller
{
    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('invite', $campaign);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $member = User::query()->where('email', $validated['email'])->firstOrFail();

        if ($campaign->members()->whereKey($member->getKey())->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Cette personne est déjà membre de la campagne.',
            ]);
        }

        $campaign->members()->attach($member, ['role' => CampaignRole::Player->value]);

        return back();
    }

    public function destroy(Campaign $campaign, User $member): RedirectResponse
    {
        Gate::authorize('removeMember', [$campaign, $member]);

        $campaign->members()
            ->wherePivot('role', CampaignRole::Player->value)
            ->detach($member);

        return back();
    }
}

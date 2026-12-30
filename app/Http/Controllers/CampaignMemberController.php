<?php

namespace App\Http\Controllers;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CampaignMemberController extends Controller
{
    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('invite', $campaign);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $member = User::query()->where('email', $validated['email'])->firstOrFail();

        $created = DB::table('campaign_user')->insertOrIgnore([
            'campaign_id' => $campaign->getKey(),
            'user_id' => $member->getKey(),
            'role' => CampaignRole::Player->value,
            'pending' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! $created) {
            throw ValidationException::withMessages([
                'email' => 'Cette personne est déjà membre de la campagne ou a une invitation en attente.',
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'L’invitation a bien été envoyée.',
        ]);

        return back();
    }

    public function accept(Request $request, Campaign $campaign): RedirectResponse
    {
        return $this->respond($request, $campaign, accept: true);
    }

    public function decline(Request $request, Campaign $campaign): RedirectResponse
    {
        return $this->respond($request, $campaign, accept: false);
    }

    private function respond(Request $request, Campaign $campaign, bool $accept): RedirectResponse
    {
        $invitation = DB::table('campaign_user')
            ->where('campaign_id', $campaign->getKey())
            ->where('user_id', $request->user()->getKey())
            ->where('role', CampaignRole::Player->value)
            ->where('pending', true);

        $changed = $accept
            ? $invitation->update(['pending' => false, 'updated_at' => now()])
            : $invitation->delete();

        abort_unless($changed > 0, 404);

        return to_route('my-games');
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

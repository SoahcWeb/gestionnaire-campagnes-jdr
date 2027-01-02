<?php

namespace App\Services;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AccountDeletion
{
    /** @return list<array{id: int, name: string, members: list<array{id: int, name: string}>}> */
    public function preview(User $user): array
    {
        $campaigns = Campaign::query()->where('created_by', $user->id)
            ->with(['members' => fn ($query) => $query->where('users.id', '!=', $user->id)->orderBy('users.name')])
            ->orderBy('id')->get();

        return array_values($campaigns->map(fn (Campaign $campaign) => [
            'id' => $campaign->id,
            'name' => $campaign->name,
            'members' => array_values($campaign->members->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
            ])->all()),
        ])->all());
    }

    /** @param array<int, int|string> $actions */
    public function delete(User $user, array $actions): void
    {
        DB::transaction(function () use ($user, $actions): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $campaigns = Campaign::query()->where('created_by', $user->id)->orderBy('id')->lockForUpdate()->get();
            if (array_diff($campaigns->modelKeys(), array_keys($actions)) !== []
                || array_diff(array_keys($actions), $campaigns->modelKeys()) !== []) {
                $this->invalidPlan();
            }

            $images = [];
            foreach ($campaigns as $campaign) {
                $members = DB::table('campaign_user')->where('campaign_id', $campaign->id)
                    ->where('user_id', '!=', $user->id)->lockForUpdate()->get();
                $accepted = $members->where('pending', false);
                $successor = (int) $actions[$campaign->id];

                if ($successor === 0 && $accepted->isEmpty()) {
                    array_push($images, ...$campaign->mediaPaths());
                    $campaign->delete();

                    continue;
                }

                if (! $accepted->contains('user_id', $successor)) {
                    $this->invalidPlan();
                }

                $campaign->creator()->associate($successor);
                $campaign->save();
                $campaign->members()->updateExistingPivot($successor, ['role' => CampaignRole::GameMaster->value]);
            }

            DB::table((string) config('auth.passwords.users.table'))->where('email', $user->email)->delete();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table((string) config('session.table'))
                    ->where('user_id', $user->id)->delete();
            }
            $user->delete();

            if ($images !== []) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($images));
            }
        });
    }

    private function invalidPlan(): never
    {
        throw ValidationException::withMessages([
            'campaign_actions' => 'Vérifiez les choix pour toutes vos campagnes. Les adhésions ou les campagnes ont pu changer.',
        ]);
    }
}

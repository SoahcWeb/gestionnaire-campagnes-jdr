<?php

namespace App\Policies;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $campaign->members()
            ->whereKey($user->getKey())
            ->exists();
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->isGameMaster($user, $campaign);
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $this->isGameMaster($user, $campaign);
    }

    public function invite(User $user, Campaign $campaign): bool
    {
        return $this->isGameMaster($user, $campaign);
    }

    public function removeMember(User $user, Campaign $campaign, User $member): bool
    {
        if (! $this->isGameMaster($user, $campaign)) {
            return false;
        }

        return $campaign->members()
            ->whereKey($member->getKey())
            ->wherePivot('role', CampaignRole::Player->value)
            ->exists();
    }

    public function generateQuest(User $user, Campaign $campaign): bool
    {
        return $this->isGameMaster($user, $campaign);
    }

    private function isGameMaster(User $user, Campaign $campaign): bool
    {
        return $campaign->members()
            ->whereKey($user->getKey())
            ->wherePivot('role', CampaignRole::GameMaster->value)
            ->exists();
    }
}

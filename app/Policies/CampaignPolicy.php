<?php

namespace App\Policies;

use App\Enums\CampaignRole;
use App\Models\Campaign;
use App\Models\Quest;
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

    public function saveQuest(User $user, Campaign $campaign): bool
    {
        return $this->isGameMaster($user, $campaign);
    }

    public function updateQuest(User $user, Campaign $campaign, Quest $quest): bool
    {
        return $quest->campaign_id === $campaign->getKey()
            && $this->isGameMaster($user, $campaign);
    }

    public function viewQuest(User $user, Campaign $campaign, Quest $quest): bool
    {
        if ($quest->campaign_id !== $campaign->getKey()) {
            return false;
        }

        if (! $this->view($user, $campaign)) {
            return false;
        }

        return $quest->status === 'saved' || $this->isGameMaster($user, $campaign);
    }

    public function readQuest(User $user, Campaign $campaign, Quest $quest): bool
    {
        return $this->viewQuest($user, $campaign, $quest);
    }

    public function modifyQuest(User $user, Campaign $campaign, Quest $quest): bool
    {
        return $this->updateQuest($user, $campaign, $quest);
    }

    private function isGameMaster(User $user, Campaign $campaign): bool
    {
        return $campaign->members()
            ->whereKey($user->getKey())
            ->wherePivot('role', CampaignRole::GameMaster->value)
            ->exists();
    }
}

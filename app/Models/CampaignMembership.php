<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $campaign_id
 * @property int $user_id
 * @property string $role
 */
class CampaignMembership extends Pivot
{
    protected $table = 'campaign_user';
}

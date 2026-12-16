<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignNote extends Model
{
    protected $fillable = ['public_text', 'private_text', 'campaign_place_id', 'game_session_id'];

    protected $hidden = ['private_text'];
}

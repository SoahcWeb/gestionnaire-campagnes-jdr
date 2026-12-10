<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignNote extends Model
{
    protected $fillable = ['public_text', 'private_text'];

    protected $hidden = ['private_text'];
}

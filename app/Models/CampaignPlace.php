<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, mixed>|null $details
 * @property array<string, mixed>|null $private_details
 * @property string|null $image_path
 */
class CampaignPlace extends Model
{
    public const TYPES = ['city', 'village', 'region', 'forest', 'building', 'ruins', 'dungeon', 'other'];

    public const STATUSES = ['undiscovered', 'discovered', 'visited'];

    protected $fillable = ['name', 'description', 'type', 'status', 'summary', 'details', 'private_details', 'image_path', 'ai_generated', 'ai_image_generated'];

    protected $casts = ['details' => 'array', 'private_details' => 'array', 'ai_generated' => 'boolean', 'ai_image_generated' => 'boolean'];
}

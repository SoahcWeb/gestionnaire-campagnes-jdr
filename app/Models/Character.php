<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property bool $ai_generated
 * @property bool $ai_sheet_generated
 */
class Character extends Model
{
    public const PROFILE_FIELDS = [
        'alias' => 'Surnom ou titre',
        'origin' => 'Espèce ou origine',
        'age' => 'Âge',
        'gender' => 'Genre',
        'profession' => 'Profession',
        'role' => 'Rôle narratif',
        'affiliation' => 'Affiliation',
        'appearance' => 'Vêtements et signes distinctifs',
        'personality' => 'Personnalité',
        'speech' => 'Manière de parler',
        'behavior' => 'Comportement',
        'history' => 'Histoire personnelle',
        'motivations' => 'Motivations',
        'goals' => 'Objectifs',
        'relationships' => 'Relations avec les autres PNJ',
        'attitude' => 'Attitude envers les joueurs',
        'clues' => 'Informations et indices',
        'skills' => 'Compétences',
        'abilities' => 'Capacités particulières',
        'equipment' => 'Équipement',
    ];

    protected $fillable = ['campaign_id', 'name', 'description', 'profile', 'secrets', 'game_sheet', 'ai_generated', 'ai_sheet_generated'];

    protected $casts = ['profile' => 'array', 'game_sheet' => 'array', 'ai_generated' => 'boolean', 'ai_sheet_generated' => 'boolean'];

    protected $hidden = ['secrets', 'game_sheet'];

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

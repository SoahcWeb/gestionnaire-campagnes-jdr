<?php

namespace App\Rules;

use App\Models\Campaign;
use App\Models\CampaignPlace;
use Illuminate\Validation\Rule;

class CampaignContentRules
{
    /** @return array<string, list<mixed>> */
    public static function place(Campaign $campaign, ?int $place = null): array
    {
        $rules = [
            'name' => [$place === null ? 'required' : 'required_without:image_file', 'string', 'max:120'],
            'type' => ['sometimes', 'required', Rule::in(CampaignPlace::TYPES)],
            'status' => ['sometimes', 'required', Rule::in(CampaignPlace::STATUSES)],
            'summary' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'details' => ['sometimes', 'array:region,access,ambience,sensory_details,interactions,public_clues,examinable,consequences,points_of_interest,character_ids,quest_ids,neighbor_ids,note_ids'],
            'details.region' => ['nullable', 'string', 'max:255'],
            'details.access' => ['nullable', 'string', 'max:5000'],
            'details.ambience' => ['nullable', 'string', 'max:5000'],
            'details.sensory_details' => ['nullable', 'string', 'max:5000'],
            'details.interactions' => ['nullable', 'string', 'max:5000'],
            'details.public_clues' => ['nullable', 'string', 'max:5000'],
            'details.examinable' => ['nullable', 'string', 'max:5000'],
            'details.consequences' => ['nullable', 'string', 'max:5000'],
            'details.points_of_interest' => ['sometimes', 'array', 'max:30'],
            'details.points_of_interest.*' => ['array:name,description'],
            'details.points_of_interest.*.name' => ['required', 'string', 'max:120'],
            'details.points_of_interest.*.description' => ['nullable', 'string', 'max:5000'],
            'private_details' => ['sometimes', 'array:clues,dangers,notes,secrets,moment,event'],
            'image_file' => ['nullable', 'prohibited_if:remove_image,1', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_image' => ['sometimes', 'boolean'],
        ];

        foreach (['clues', 'dangers', 'notes', 'secrets', 'moment', 'event'] as $field) {
            $rules['private_details.'.$field] = ['nullable', 'string', 'max:10000'];
        }

        foreach (['character_ids' => 'characters', 'quest_ids' => 'quests', 'neighbor_ids' => 'campaign_places', 'note_ids' => 'campaign_notes'] as $field => $table) {
            $rules['details.'.$field] = ['sometimes', 'array', 'max:100'];
            $rules['details.'.$field.'.*'] = ['integer', 'distinct', Rule::exists($table, 'id')->where('campaign_id', $campaign->id)];
        }

        if ($place !== null) {
            $rules['details.neighbor_ids.*'][] = Rule::notIn([$place]);
        }

        return $rules;
    }

    /** @return array<string, list<mixed>> */
    public static function quest(Campaign $campaign, ?int $quest = null): array
    {
        $textFields = [
            'description', 'objective', 'secondary_objectives', 'duration',
            'difficulty', 'mood', 'rewards', 'consequences', 'private_notes',
        ];
        $keys = [...$textFields, 'type', 'start_place_id', 'place_ids', 'character_ids', 'quest_ids'];
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(['proposed', 'saved'])],
            'image_settings' => ['sometimes', 'array:mode,description,style', 'min:1'],
            'image_settings.mode' => ['required_with:image_settings', Rule::in(['default', 'upload', 'generate'])],
            'image_settings.description' => ['exclude_unless:image_settings.mode,generate', 'required', 'string', 'max:5000'],
            'image_settings.style' => ['exclude_unless:image_settings.mode,generate', 'nullable', 'string', 'max:255'],
            'image_file' => ['exclude_unless:image_settings.mode,upload', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'details' => ['sometimes', 'array:'.implode(',', $keys)],
            'details.type' => ['nullable', Rule::in(['investigation', 'exploration', 'social', 'combat', 'infiltration', 'survival', 'other'])],
            'details.start_place_id' => ['nullable', 'integer', Rule::exists('campaign_places', 'id')->where('campaign_id', $campaign->id)],
        ];

        foreach ($textFields as $field) {
            $rules['details.'.$field] = ['nullable', 'string', 'max:10000'];
        }

        foreach (['place_ids' => 'campaign_places', 'character_ids' => 'characters', 'quest_ids' => 'quests'] as $field => $table) {
            $rules['details.'.$field] = ['sometimes', 'array', 'max:100'];
            $rules['details.'.$field.'.*'] = ['integer', 'distinct', Rule::exists($table, 'id')->where('campaign_id', $campaign->id)];
        }

        if ($quest !== null) {
            $rules['details.quest_ids.*'][] = Rule::notIn([$quest]);
        }

        return $rules;
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CampaignSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $campaign = $this->route('campaign');
        $gameType = $campaign?->game_type ?? $this->input('game_type');

        return $campaign ? Gate::allows('update', $campaign) : Gate::allows('create', Campaign::class);
    }

    public function rules(): array
    {
        $campaign = $this->route('campaign');

        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'context' => ['nullable', 'string', 'max:10000'],
            'game_type' => [$campaign ? 'prohibited' : 'nullable', 'string', Rule::in(array_keys(Campaign::GAME_SYSTEMS))],
            'settings' => ['sometimes', 'array:house_rules,expected_players,starting_experience,include_themes,avoid_themes,map_mode,map_description,map_style'],
            'settings.house_rules' => ['nullable', 'string', 'max:10000'],
            'settings.expected_players' => ['nullable', 'integer', 'min:1', 'max:100'],
            'settings.starting_experience' => [
                Rule::excludeIf(! in_array($gameType, ['Dungeons & Dragons 5e', 'AD&D', 'Vampire : la Mascarade'], true)),
                'nullable', 'string', 'max:255',
            ],
            'settings.include_themes' => ['nullable', 'string', 'max:5000'],
            'settings.avoid_themes' => ['nullable', 'string', 'max:5000'],
            'settings.map_mode' => ['required_with:settings', Rule::in(['none', 'upload', 'generate'])],
            'settings.map_description' => ['exclude_unless:settings.map_mode,generate', 'nullable', 'string', 'max:5000'],
            'settings.map_style' => ['exclude_unless:settings.map_mode,generate', 'nullable', 'string', 'max:255'],
            'map_file' => [
                'exclude_unless:settings.map_mode,upload',
                Rule::requiredIf($this->input('settings.map_mode') === 'upload' && ! $campaign?->map_path),
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240',
            ],
        ];
    }
}

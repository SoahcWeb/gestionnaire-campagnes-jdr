<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use App\Services\NpcGameSheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ExcludeIf;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\RequiredIf;

class CampaignSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $campaign = $this->route('campaign');

        return $campaign instanceof Campaign
            ? Gate::allows('update', $campaign)
            : $campaign === null && Gate::allows('create', Campaign::class);
    }

    /** @return array<string, list<string|ExcludeIf|In|RequiredIf>> */
    public function rules(): array
    {
        $routeCampaign = $this->route('campaign');
        $campaign = $routeCampaign instanceof Campaign ? $routeCampaign : null;
        $gameType = ($campaign !== null ? $campaign->game_type : null) ?? $this->input('game_type');

        return self::settingsRules($gameType, $this->input('settings.map_mode'), $campaign);
    }

    /** @return array<string, list<string|ExcludeIf|In|RequiredIf>> */
    public static function settingsRules(mixed $gameType, mixed $mapMode, ?Campaign $campaign = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'context' => ['nullable', 'string', 'max:10000'],
            'game_type' => [$campaign ? 'prohibited' : 'nullable', 'string', Rule::in(array_keys(Campaign::GAME_SYSTEMS))],
            'frame' => [$campaign ? 'prohibited' : 'nullable', 'string', Rule::in(Campaign::framesFor($gameType))],
            'settings' => ['sometimes', 'array:house_rules,expected_players,starting_experience,include_themes,avoid_themes,map_mode,map_description,map_style,npc_ruleset'],
            'settings.npc_ruleset' => ['nullable', Rule::in(array_keys(NpcGameSheet::editions($gameType)))],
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
                Rule::requiredIf($mapMode === 'upload' && ! $campaign?->map_path),
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240',
            ],
        ];
    }
}

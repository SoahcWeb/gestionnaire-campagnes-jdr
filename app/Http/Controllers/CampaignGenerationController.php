<?php

namespace App\Http\Controllers;

use App\Http\Requests\CampaignSettingsRequest;
use App\Models\Campaign;
use App\Rules\CampaignContentRules;
use App\Services\AiProvenance;
use App\Services\CampaignProposalGenerator;
use App\Services\NpcGameSheet;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CampaignGenerationController extends Controller
{
    public function campaign(Request $request, CampaignProposalGenerator $generator): JsonResponse
    {
        Gate::authorize('create', Campaign::class);
        $input = $request->validate([
            ...$this->inputRules(),
            'game_type' => ['required', 'string', Rule::in(array_keys(Campaign::GAME_SYSTEMS))],
            'npc_ruleset' => ['nullable', Rule::in(array_keys(NpcGameSheet::editions($request->input('game_type'))))],
        ]);
        $proposal = Arr::only($generator->generateCampaign($input), ['name', 'description', 'context', 'settings']);
        if (is_array($proposal['settings'] ?? null)) {
            $proposal['settings']['map_mode'] = 'none';
        }
        $proposal['game_type'] = $input['game_type'];
        $rules = CampaignSettingsRequest::settingsRules($input['game_type'], 'none');
        foreach (['description', 'context'] as $field) {
            $rules[$field][] = 'required';
        }

        return $this->response($request, 'campaign', Validator::make($proposal, $rules));
    }

    public function place(Request $request, Campaign $campaign, CampaignProposalGenerator $generator): JsonResponse
    {
        Gate::authorize('update', $campaign);

        return $this->propose($request, $campaign, $generator, 'place');
    }

    public function quest(Request $request, Campaign $campaign, CampaignProposalGenerator $generator): JsonResponse
    {
        Gate::authorize('generateQuest', $campaign);

        return $this->propose($request, $campaign, $generator, 'quest');
    }

    private function propose(Request $request, Campaign $campaign, CampaignProposalGenerator $generator, string $kind): JsonResponse
    {
        $rules = $this->inputRules();
        if ($kind === 'quest') {
            $rules['participant_ids'] = ['sometimes', 'array', 'max:30'];
            $rules['participant_ids.*'] = ['integer', 'distinct', Rule::exists('characters', 'id')->where('campaign_id', $campaign->id)];
            $rules['party_details'] = ['nullable', 'string', 'max:5000'];
        }
        $input = $request->validate($rules);
        $proposal = $generator->generate($campaign, $kind, $input);
        $place = $kind === 'place';
        $allowed = $place ? ['name', 'type', 'summary', 'description', 'details', 'private_details'] : ['title', 'summary', 'details'];
        $contentRules = $place ? CampaignContentRules::place($campaign) : CampaignContentRules::quest($campaign);
        $required = $place ? ['summary', 'description', 'type'] : ['summary', 'details.objective'];
        foreach ($required as $field) {
            $contentRules[$field] = [
                'required',
                ...array_filter($contentRules[$field], fn (mixed $rule): bool => ! in_array($rule, ['nullable', 'sometimes', 'required'], true)),
            ];
        }
        $lists = $place
            ? ['points_of_interest', 'character_ids', 'quest_ids', 'neighbor_ids', 'note_ids']
            : ['place_ids', 'character_ids', 'quest_ids'];
        foreach ($lists as $field) {
            $contentRules['details.'.$field][] = 'list';
        }
        $validator = Validator::make(
            Arr::only($proposal, $allowed),
            Arr::where($contentRules, fn (array $rules, string $field): bool => in_array(explode('.', $field, 2)[0], $allowed, true)),
        );

        return $this->response($request, "$kind:$campaign->id", $validator, ['status' => $place ? 'undiscovered' : 'proposed']);
    }

    /** @return array<string, list<string>> */
    private function inputRules(): array
    {
        return [
            'idea' => ['nullable', 'string', 'max:5000'],
            'constraints' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @param array<string, mixed> $defaults */
    private function response(Request $request, string $scope, ValidatorContract $validator, array $defaults = []): JsonResponse
    {
        abort_if($validator->fails(), 502, 'La proposition IA reçue est invalide.');

        return response()->json([
            'proposal' => [...$validator->validated(), ...$defaults],
            'ai_proof' => AiProvenance::issue($request, $scope),
        ])
            ->header('Cache-Control', 'private, no-store');
    }
}

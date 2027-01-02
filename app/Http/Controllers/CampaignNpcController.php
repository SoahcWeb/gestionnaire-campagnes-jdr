<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignPlace;
use App\Models\Character;
use App\Models\Quest;
use App\Services\AiProvenance;
use App\Services\CampaignProposalGenerator;
use App\Services\NpcGameSheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type SheetInput from NpcGameSheet
 * @phpstan-import-type Sheet from NpcGameSheet
 *
 * @phpstan-type NpcInput array{name: string, description?: string|null, profile?: array<string, string|null>|null, secrets?: string|null, game_sheet?: SheetInput|null}
 * @phpstan-type Npc array{name: string, description?: string|null, profile?: array<string, string|null>|null, secrets?: string|null, game_sheet?: Sheet|null}
 */
class CampaignNpcController extends Controller
{
    public const MAX_BATCH = 5;

    public const ROLES = [
        'quest_giver' => 'Donneur de quête',
        'ally' => 'Allié',
        'adversary' => 'Adversaire narratif',
        'witness' => 'Témoin',
        'merchant' => 'Marchand',
        'supporting' => 'Personnage secondaire',
        'free' => 'Rôle libre',
    ];

    public const DETAIL_LEVELS = [
        'brief' => 'Concis',
        'standard' => 'Standard',
        'detailed' => 'Détaillé',
    ];

    public function generate(Request $request, Campaign $campaign, string $kind, int $entry, CampaignProposalGenerator $generator): JsonResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $target = $this->entry($campaign, $kind, $entry);
        $input = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:'.self::MAX_BATCH],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'role_description' => ['nullable', 'required_if:role,free', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:3000'],
            'ruleset' => ['nullable', Rule::in(array_keys(NpcGameSheet::editions($campaign->game_type)))],
            'power' => ['nullable', Rule::in(['modest', 'standard', 'formidable'])],
            'detail' => ['required', Rule::in(array_keys(self::DETAIL_LEVELS))],
        ]);

        $configuredEdition = NpcGameSheet::active($campaign);
        $edition = $input['ruleset'] ?? $configuredEdition;
        if ($configuredEdition !== null && $edition !== $configuredEdition) {
            throw ValidationException::withMessages(['ruleset' => 'Utilisez l’édition configurée dans la campagne.']);
        }

        $lock = Cache::lock("campaign-npcs:{$campaign->id}:{$kind}:{$entry}", 75);
        abort_unless($lock->get(), 429, 'Une génération de PNJ est déjà en cours pour cette fiche.');
        try {
            $count = (int) $input['count'];
            $proposal = $generator->generateCharacters($campaign, $target, [
                ...$input,
                'count' => $count,
                'role' => $input['role'] === 'free' ? $input['role_description'] : self::ROLES[$input['role']],
                'detail' => self::DETAIL_LEVELS[$input['detail']],
            ], $edition);
            $rules = $this->rules('size:'.$count);
            if ($edition !== null) {
                $rules['npcs.*.game_sheet'][0] = 'required';
            }
            $validator = Validator::make($proposal, $rules);
            abort_if($validator->fails(), 502, $edition === null
                ? 'La proposition de PNJ reçue est invalide.'
                : 'La proposition IA est invalide ou ne contient pas la fiche de jeu demandée.');

            try {
                $npcs = $this->validateSheets($campaign, $validator->validated()['npcs']);
                foreach ($npcs as $npc) {
                    if (isset($npc['game_sheet'])) {
                        NpcGameSheet::requireCoreValues($npc['game_sheet']);
                    }
                }
            } catch (ValidationException $exception) {
                abort(502, 'Statistiques de la proposition incomplètes ou invalides. '.$exception->validator->errors()->first());
            }
            foreach ($npcs as &$npc) {
                $npc['game_sheet'] = NpcGameSheet::present($npc['game_sheet'] ?? null);
            }
            unset($npc);
            $names = collect($npcs)->pluck('name')->map($this->nameKey(...));
            $existing = $campaign->characters()->pluck('name')->map($this->nameKey(...));
            abort_if(
                $names->contains('') || $names->unique()->count() !== $count || $names->intersect($existing)->isNotEmpty(),
                502,
                'La proposition contient des noms vides ou déjà utilisés. Vous pouvez relancer la génération.',
            );

            return response()->json([
                'proposal' => ['npcs' => $npcs],
                'ai_proof' => AiProvenance::issue($request, "npcs:$campaign->id:$kind:$entry"),
            ])
                ->header('Cache-Control', 'private, no-store');
        } finally {
            $lock->release();
        }
    }

    public function store(Request $request, Campaign $campaign, string $kind, int $entry): RedirectResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $this->entry($campaign, $kind, $entry);
        $data = $request->validateWithBag('entryNpcs', $this->rules('min:1'));
        try {
            $npcs = $this->validateSheets($campaign, $data['npcs']);
        } catch (ValidationException $exception) {
            throw $exception->errorBag('entryNpcs');
        }
        $generated = AiProvenance::verifies($request, "npcs:$campaign->id:$kind:$entry");
        DB::transaction(function () use ($campaign, $kind, $entry, $npcs, $generated): void {
            // Serialize name matching across all entries of the campaign.
            Campaign::query()->lockForUpdate()->findOrFail($campaign->id);
            $target = $this->entry($campaign, $kind, $entry, lock: true);
            $existing = $campaign->characters()->get(['id', 'name'])->keyBy(fn (Character $character): string => $this->nameKey($character->name));
            $ids = $this->ids($target);

            foreach ($npcs as $candidate) {
                $name = Str::squish($candidate['name']);
                $key = $this->nameKey($name);
                $character = $existing->get($key);
                if ($character === null) {
                    $character = $campaign->characters()->create([
                        ...$candidate,
                        'name' => $name,
                        'profile' => $candidate['profile'] ?? [],
                        'ai_generated' => $generated,
                        'ai_sheet_generated' => $generated && isset($candidate['game_sheet']),
                    ]);
                    $existing->put($key, $character);
                }
                $ids[] = $character->id;
            }

            $this->updateLinks($target, $ids);
        }, 3);

        return back();
    }

    public function generateSheet(Request $request, Campaign $campaign, string $kind, int $entry, int $character, CampaignProposalGenerator $generator): JsonResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $target = $this->entry($campaign, $kind, $entry);
        abort_unless(in_array($character, $this->ids($target), true), 404);
        $npc = $campaign->characters()->findOrFail($character);
        $data = $request->validate(['ruleset' => ['required', 'string']]);
        $edition = $this->sheetEdition($campaign, $npc, $data['ruleset']);
        $lock = Cache::lock("campaign-npc-sheet:{$campaign->id}:{$character}", 75);
        abort_unless($lock->get(), 429, 'Une génération de fiche est déjà en cours pour ce PNJ.');
        try {
            $proposal = $generator->generateCharacterSheet($campaign, $target, $npc, $edition);
            $sheet = $proposal['game_sheet'] ?? null;
            abort_unless(is_array($sheet), 502, 'La réponse IA ne contient aucune fiche de jeu.');
            try {
                $sheet = NpcGameSheet::validate($sheet, $edition);
                NpcGameSheet::requireCoreValues($sheet);
            } catch (ValidationException $exception) {
                abort(502, 'Fiche de jeu incomplète ou invalide. '.$exception->validator->errors()->first());
            }

            return response()->json([
                'proposal' => NpcGameSheet::present($sheet),
                'ai_proof' => AiProvenance::issue($request, "sheet:$campaign->id:$character"),
            ])
                ->header('Cache-Control', 'private, no-store');
        } finally {
            $lock->release();
        }
    }

    private function sheetEdition(Campaign $campaign, Character $npc, mixed $requested): string
    {
        $fixed = $npc->game_sheet['ruleset'] ?? NpcGameSheet::active($campaign);
        if (! is_string($requested) || ($fixed !== null && $requested !== $fixed)
            || ! isset(NpcGameSheet::editions($campaign->game_type)[$requested])) {
            throw ValidationException::withMessages(['ruleset' => 'Choisissez une édition compatible avec la campagne et la fiche existante.']);
        }

        return $requested;
    }

    public function updateSheet(Request $request, Campaign $campaign, string $kind, int $entry, int $character): RedirectResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $target = $this->entry($campaign, $kind, $entry);
        abort_unless(in_array($character, $this->ids($target), true), 404);
        $npc = $campaign->characters()->findOrFail($character);
        $data = $request->validateWithBag('entryNpcs', [
            'game_sheet' => ['required', 'array:ruleset,values,lists'],
        ]);
        try {
            $sheet = NpcGameSheet::validate($data['game_sheet'], $this->sheetEdition($campaign, $npc, $data['game_sheet']['ruleset'] ?? null));
        } catch (ValidationException $exception) {
            throw $exception->errorBag('entryNpcs');
        }
        $npc->update([
            'game_sheet' => $sheet,
            'ai_sheet_generated' => $npc->ai_sheet_generated || AiProvenance::verifies($request, "sheet:$campaign->id:$character"),
        ]);

        return back();
    }

    /**
     * @param  list<NpcInput>  $npcs
     * @return list<Npc>
     */
    private function validateSheets(Campaign $campaign, array $npcs): array
    {
        $edition = NpcGameSheet::active($campaign);
        $validated = [];
        foreach ($npcs as $index => $npc) {
            $sheet = $npc['game_sheet'] ?? null;
            if ($sheet === null) {
                if (array_key_exists('game_sheet', $npc)) {
                    $npc['game_sheet'] = null;
                }
                $validated[] = $npc;

                continue;
            }

            try {
                $requested = $sheet['ruleset'] ?? null;
                $compatible = is_string($requested) && isset(NpcGameSheet::editions($campaign->game_type)[$requested]);
                $validated[] = [...$npc, 'game_sheet' => $this->validateSheet($sheet, $edition ?? ($compatible ? $requested : null))];
            } catch (ValidationException $exception) {
                $errors = [];
                foreach ($exception->errors() as $key => $messages) {
                    $errors["npcs.$index.game_sheet.$key"] = $messages;
                }
                throw ValidationException::withMessages($errors);
            }
        }

        return $validated;
    }

    /**
     * @param  SheetInput  $sheet
     * @return Sheet
     */
    private function validateSheet(array $sheet, ?string $edition): array
    {
        if ($edition === null) {
            throw ValidationException::withMessages(['ruleset' => 'Choisissez d’abord une édition dans les réglages de la campagne.']);
        }

        return NpcGameSheet::validate($sheet, $edition);
    }

    public function attach(Request $request, Campaign $campaign, string $kind, int $entry): RedirectResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $this->entry($campaign, $kind, $entry);
        $data = $request->validateWithBag('entryNpcs', [
            'character_id' => ['required', 'integer', Rule::exists('characters', 'id')->where('campaign_id', $campaign->id)],
        ]);

        DB::transaction(function () use ($campaign, $kind, $entry, $data): void {
            $target = $this->entry($campaign, $kind, $entry, lock: true);
            $this->updateLinks($target, [...$this->ids($target), (int) $data['character_id']]);
        }, 3);

        return back();
    }

    public function detach(Campaign $campaign, string $kind, int $entry, int $character): RedirectResponse
    {
        $this->authorizeEntry($campaign, $kind);
        $campaign->characters()->findOrFail($character);

        DB::transaction(function () use ($campaign, $kind, $entry, $character): void {
            $target = $this->entry($campaign, $kind, $entry, lock: true);
            $this->updateLinks($target, array_diff($this->ids($target), [$character]));
        }, 3);

        return back();
    }

    private function authorizeEntry(Campaign $campaign, string $kind): void
    {
        Gate::authorize($kind === 'places' ? 'update' : 'generateQuest', $campaign);
    }

    private function entry(Campaign $campaign, string $kind, int $id, bool $lock = false): CampaignPlace|Quest
    {
        $entries = $kind === 'places' ? $campaign->places() : $campaign->quests();
        if ($lock) {
            $entries->lockForUpdate();
        }

        return $entries->findOrFail($id);
    }

    /** @return list<int> */
    private function ids(CampaignPlace|Quest $entry): array
    {
        return array_values(array_map(intval(...), $entry->details['character_ids'] ?? []));
    }

    /** @param array<int, int> $ids */
    private function updateLinks(CampaignPlace|Quest $entry, array $ids): void
    {
        $entry->update([
            'details' => [...($entry->details ?? []), 'character_ids' => array_values(array_unique($ids))],
        ]);
    }

    private function nameKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    /** @return array<string, list<string>> */
    private function rules(string $countRule): array
    {
        $fields = array_keys(Character::PROFILE_FIELDS);
        $rules = [
            'npcs' => ['required', 'array', 'list', $countRule, 'max:'.self::MAX_BATCH],
            'npcs.*' => ['required', 'array:name,description,profile,secrets,game_sheet'],
            'npcs.*.name' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'npcs.*.description' => ['nullable', 'string', 'max:2000'],
            'npcs.*.profile' => ['nullable', 'array:'.implode(',', $fields)],
            'npcs.*.secrets' => ['nullable', 'string', 'max:3000'],
            'npcs.*.game_sheet' => ['nullable', 'array:ruleset,values,lists'],
        ];
        foreach ($fields as $field) {
            $rules["npcs.*.profile.$field"] = ['nullable', 'string', 'max:1200'];
        }

        return $rules;
    }
}

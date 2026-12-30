<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * @phpstan-type Field array{label: string, min?: int, max?: int, options?: array<int|string, string>, dice?: true}
 * @phpstan-type ListSchema array{label: string, fields: array<string, Field>}
 * @phpstan-type SheetSchema array{fields: array<string, Field>, lists: array<string, ListSchema>}
 * @phpstan-type LabeledSchema array{label: string, fields: array<string, Field>, lists: array<string, ListSchema>}
 * @phpstan-type SheetInput array{ruleset?: mixed, values?: mixed, lists?: mixed}
 * @phpstan-type Values array<string, int|string>
 * @phpstan-type Rows array<string, list<array<array-key, mixed>>>
 * @phpstan-type Sheet array{ruleset: string, values: Values, lists: Rows}
 * @phpstan-type Threshold array{normal: int, hard: int, extreme: int}
 * @phpstan-type Thresholds array{values: array<string, Threshold>, skills: list<Threshold|null>}
 * @phpstan-type PresentedSheet array{ruleset: string, values: Values, lists: Rows, derived: array<string, int|float|string>, thresholds: Thresholds|null, missingEssentials: list<string>}
 */
class NpcGameSheet
{
    private const SYSTEMS = [
        'Dungeons & Dragons 5e' => ['dnd5e' => 'D&D 5e (2014)', 'dnd2024' => 'D&D 5e (2024)'],
        'L’Appel de Cthulhu' => ['coc7' => 'L’Appel de Cthulhu · 7e', 'coc6' => 'L’Appel de Cthulhu · 6e'],
        'Vampire : la Mascarade' => ['v5' => 'Vampire · V5', 'v20' => 'Vampire · V20'],
        'Star Wars' => ['eote' => 'Star Wars · Edge of the Empire', 'saga' => 'Star Wars · Saga Edition', 'd6' => 'Star Wars · D6'],
    ];

    /** @return array<string, string> */
    public static function editions(mixed $gameType): array
    {
        return is_string($gameType) ? (self::SYSTEMS[$gameType] ?? []) : [];
    }

    public static function active(Campaign $campaign): ?string
    {
        $edition = $campaign->settings['npc_ruleset'] ?? match ($campaign->game_type) {
            'Dungeons & Dragons 5e' => 'dnd5e',
            'L’Appel de Cthulhu' => 'coc7',
            default => null,
        };

        return is_string($edition) && isset(self::editions($campaign->game_type)[$edition]) ? $edition : null;
    }

    /** @return array<string, LabeledSchema> */
    public static function schemas(Campaign $campaign): array
    {
        $schemas = [];
        foreach (self::editions($campaign->game_type) as $edition => $label) {
            $schemas[$edition] = ['label' => $label, ...self::schema($edition)];
        }

        return $schemas;
    }

    /** @return SheetSchema */
    private static function schema(string $ruleset): array
    {
        $int = static fn (string $label, int $min = 0, int $max = 100) => ['label' => $label, 'min' => $min, 'max' => $max];
        $text = static fn (string $label) => ['label' => $label];
        $choice = static fn (string $label, array $options) => ['label' => $label, 'options' => $options];
        $attributes = static fn (array $labels, int $min, int $max) => array_map(fn ($label) => $int($label, $min, $max), $labels);
        $dnd = ['str' => 'FOR', 'dex' => 'DEX', 'con' => 'CON', 'int' => 'INT', 'wis' => 'SAG', 'cha' => 'CHA'];
        $cr = ['0', '1/8', '1/4', '1/2', ...array_map(strval(...), range(1, 30))];
        $coc = ['str' => 'FOR', 'con' => 'CON', 'siz' => 'TAI', 'dex' => 'DEX', 'app' => 'APP', 'int' => 'INT', 'pow' => 'POU', 'edu' => 'ÉDU'];
        $edge = ['brawn' => 'Vigueur', 'agility' => 'Agilité', 'intellect' => 'Intelligence', 'cunning' => 'Ruse', 'willpower' => 'Volonté', 'presence' => 'Présence'];
        $vampire = [
            'strength' => 'Force', 'dexterity' => 'Dextérité', 'stamina' => 'Vigueur',
            'charisma' => 'Charisme', 'manipulation' => 'Manipulation',
            ...($ruleset === 'v5' ? ['composure' => 'Sang-froid'] : ['appearance' => 'Apparence']),
            'intelligence' => 'Intelligence', 'wits' => 'Astuce',
            ...($ruleset === 'v5' ? ['resolve' => 'Résolution'] : ['perception' => 'Perception']),
        ];
        $rated = static fn (string $label, array $fields) => ['label' => $label, 'fields' => ['name' => $text('Nom'), ...$fields]];
        $notes = $text('Description');

        [$fields, $lists] = match ($ruleset) {
            'dnd5e', 'dnd2024' => [[
                ...$attributes($dnd, 1, 30),
                'ac' => $int('CA', 0, 40), 'hp' => $int('PV actuels', 0, 2000),
                'hp_max' => $int('PV maximum', 1, 2000), 'initiative_bonus' => $int('Ajustement d’initiative', -20, 40),
                'speed' => $text('Vitesse et modes de déplacement'),
                'cr' => $choice('Facteur de puissance', array_combine($cr, $cr)),
                'proficiency' => $int('Maîtrise (dérogation)', 0, 12),
                'resistances' => $text('Résistances'), 'immunities' => $text('Immunités'), 'vulnerabilities' => $text('Vulnérabilités'),
                'spell_ability' => $choice('Caractéristique d’incantation', $dnd),
                'spell_dc_override' => $int('DD des sorts (dérogation)', 1, 40),
            ], [
                'saves' => $rated('Jets de sauvegarde (bonus explicites)', [
                    'name' => $choice('Caractéristique', array_combine($dnd, $dnd)),
                    'bonus' => $int('Bonus', -20, 40),
                ]),
                'skills' => $rated('Compétences', ['bonus' => $int('Bonus', -20, 40)]),
                'actions' => $rated('Actions', [
                    'attack' => $int('Bonus d’attaque', -20, 40), 'damage' => $text('Dés de dégâts'),
                    'damage_type' => $text('Type de dégâts'), 'notes' => $notes,
                ]),
                'bonus_actions' => $rated('Actions bonus', ['notes' => $notes]),
                'reactions' => $rated('Réactions', ['notes' => $notes]),
                'traits' => $rated('Capacités spéciales', ['notes' => $notes]),
                'spells' => $rated('Sorts', ['level' => $int('Niveau (0 = sort mineur)', 0, 9), 'notes' => $notes]),
                'slots' => ['label' => 'Emplacements de sorts', 'fields' => ['level' => $int('Niveau', 1, 9), 'count' => $int('Maximum', 0, 20), 'remaining' => $int('Restants', 0, 20)]],
            ]],
            'coc6', 'coc7' => [[
                ...$attributes($coc, 1, $ruleset === 'coc7' ? 999 : 199),
                'hp' => $int('PV actuels', 0, 999), 'sanity' => $int('Santé mentale actuelle', 0, 99),
                'magic' => $int('Points de magie actuels', 0, 999),
                'move' => $int('Mouvement (dérogation)', 0, 99), 'damage_bonus_override' => $text('Bonus aux dégâts (dérogation)'),
                ...($ruleset === 'coc7' ? ['age' => $int('Âge pour le mouvement', 0, 99)] : []),
                ...($ruleset === 'coc7' ? ['build_override' => $int('Carrure (dérogation)', -10, 40)] : []),
                'credit' => $int('Crédit social (%)'), 'supernatural' => $text('Particularités surnaturelles'),
            ], ['skills' => $rated('Compétences', ['percent' => $int('Pourcentage', 0, 999)])]],
            'v5', 'v20' => [[
                'clan' => $text('Clan'), 'generation' => $int('Génération', 1, 16), 'allegiance' => $text('Affiliation'),
                ...$attributes($vampire, 1, 10),
                'health' => $int('Santé actuelle', 0, 30), 'willpower' => $int('Volonté actuelle', 0, 20),
                'humanity' => $int('Humanité', 0, 10),
                ...($ruleset === 'v5' ? [
                    'hunger' => $int('Soif', 0, 5), 'blood_potency' => $int('Puissance du sang', 0, 10),
                ] : [
                    'health_max' => $int('Niveaux de santé', 1, 30), 'willpower_max' => $int('Volonté permanente', 1, 10),
                    'blood_pool' => $int('Réserve de sang', 0, 100), 'blood_pool_max' => $int('Réserve de sang maximum', 0, 100),
                ]),
                'bane' => $text('Faiblesse de clan'), 'special' => $text('Capacités particulières'),
            ], [
                'skills' => $rated('Compétences', ['rank' => $int('Niveau', 0, 10), 'specialty' => $text('Spécialité')]),
                'disciplines' => $rated('Disciplines', ['rank' => $int('Niveau', 0, 10), 'powers' => $text('Pouvoirs et niveaux')]),
            ]],
            'eote' => [[
                ...$attributes($edge, 1, 10),
                'wounds' => $int('Seuil de blessures', 1, 100), 'strain' => $int('Seuil de stress'),
                'melee_defense' => $int('Défense au corps à corps', 0, 4), 'ranged_defense' => $int('Défense à distance', 0, 4),
                'soak_bonus' => $int('Encaissement supplémentaire (armure et talents)', 0, 40),
                'career' => $text('Carrière'), 'specialization' => $text('Spécialisation'),
                'force_rating' => $int('Valeur de Force', 0, 10), 'force' => $text('Capacités de la Force'),
            ], [
                'skills' => $rated('Compétences', ['rank' => $int('Rang', 0, 5)]),
                'talents' => $rated('Talents', ['rank' => $int('Rang', 0, 10), 'notes' => $notes]),
            ]],
            'saga' => [[
                ...$attributes($dnd, 1, 50),
                'level' => $int('Niveau', 1, 20), 'hp' => $int('PV actuels', 0, 2000), 'hp_max' => $int('PV maximum', 1, 2000),
                'reflex' => $int('Défense de Réflexes'), 'fortitude' => $int('Défense de Vigueur'),
                'will' => $int('Défense de Volonté'), 'threshold' => $int('Seuil de dégâts'),
                'speed' => $text('Vitesse'), 'class' => $text('Classe'), 'force' => $text('Pouvoirs et points de Force'),
            ], ['skills' => $rated('Compétences', ['bonus' => $int('Bonus', -20, 50)]), 'talents' => $rated('Talents et dons', ['notes' => $notes])]],
            'd6' => [[
                'dexterity' => ['label' => 'Dextérité', 'dice' => true], 'knowledge' => ['label' => 'Connaissances', 'dice' => true],
                'mechanical' => ['label' => 'Mécanique', 'dice' => true], 'perception' => ['label' => 'Perception', 'dice' => true],
                'strength' => ['label' => 'Vigueur', 'dice' => true], 'technical' => ['label' => 'Technique', 'dice' => true],
                'move' => $int('Déplacement'), 'wound_status' => $text('État des blessures'), 'template' => $text('Archétype'),
                'force_points' => $int('Points de Force'), 'character_points' => $int('Points de personnage'),
                'force' => $text('Pouvoirs de la Force'),
            ], ['skills' => $rated('Compétences', ['dice' => ['label' => 'Code-dé', 'dice' => true]])]],
            default => throw new InvalidArgumentException("Édition de jeu inconnue : $ruleset"),
        };

        return ['fields' => $fields, 'lists' => $lists];
    }

    /**
     * @param  SheetInput  $data
     * @return Sheet
     */
    public static function validate(array $data, string $edition): array
    {
        $schema = self::schema($edition);
        $rules = [
            'ruleset' => ['required', Rule::in([$edition])],
            'values' => ['sometimes', 'array:'.implode(',', array_keys($schema['fields']))],
            'lists' => ['sometimes', 'array:'.implode(',', array_keys($schema['lists']))],
        ];
        foreach ($schema['fields'] as $key => $field) {
            $rules["values.$key"] = self::fieldRules($field);
        }
        foreach ($schema['lists'] as $key => $list) {
            $rules["lists.$key"] = ['sometimes', 'array', 'list', 'max:30'];
            $rules["lists.$key.*"] = ['array:'.implode(',', array_keys($list['fields']))];
            foreach ($list['fields'] as $field => $description) {
                $rules["lists.$key.*.$field"] = self::fieldRules($description);
            }
            $identifier = $key === 'slots' ? 'level' : 'name';
            $rules["lists.$key.*.$identifier"][0] = 'required';
            $rules["lists.$key.*.$identifier"][] = 'distinct:ignore_case';
        }

        $validated = Validator::make($data, $rules)->validate();
        $values = array_filter($validated['values'] ?? [], fn ($value) => $value !== null && $value !== '');
        $sheet = ['ruleset' => $edition, 'values' => $values, 'lists' => $validated['lists'] ?? []];
        $derived = self::derived($sheet);
        foreach ([
            'hp' => $values['hp_max'] ?? $derived['PV maximum'] ?? null,
            'health' => $values['health_max'] ?? $derived['Santé maximale'] ?? null,
            'willpower' => $values['willpower_max'] ?? $derived['Volonté maximale'] ?? null,
            'blood_pool' => $values['blood_pool_max'] ?? null,
            'magic' => $derived['Points de magie maximum'] ?? null,
        ] as $key => $max) {
            if ($max !== null && isset($values[$key]) && $values[$key] > $max) {
                throw ValidationException::withMessages(["values.$key" => 'La valeur actuelle dépasse son maximum.']);
            }
        }
        foreach ($sheet['lists']['slots'] ?? [] as $slot) {
            if (isset($slot['remaining'], $slot['count']) && $slot['remaining'] > $slot['count']) {
                throw ValidationException::withMessages(['lists.slots' => 'Les emplacements restants dépassent le maximum.']);
            }
        }

        return $sheet;
    }

    /**
     * @param  Field  $field
     * @return list<string|In>
     */
    private static function fieldRules(array $field): array
    {
        return match (true) {
            isset($field['options']) => ['nullable', Rule::in(array_keys($field['options']))],
            isset($field['min'], $field['max']) => ['nullable', 'integer', 'min:'.$field['min'], 'max:'.$field['max']],
            isset($field['dice']) => ['nullable', 'string', 'regex:/^[1-9][0-9]?D(?:\\+[12])?$/i'],
            default => ['nullable', 'string', 'max:1200'],
        };
    }

    /**
     * @param  Sheet  $sheet
     * @return array<string, int|float|string>
     */
    public static function derived(array $sheet): array
    {
        $ruleset = $sheet['ruleset'];
        $v = $sheet['values'];
        $numbers = [];
        foreach ($v as $key => $value) {
            $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number !== false) {
                $numbers[$key] = $number;
            }
        }
        $out = [];
        if (in_array($ruleset, ['dnd5e', 'dnd2024', 'saga'], true)) {
            $mod = fn (string $key): int => (int) floor(($numbers[$key] - 10) / 2);
            foreach (['str' => 'FOR', 'dex' => 'DEX', 'con' => 'CON', 'int' => 'INT', 'wis' => 'SAG', 'cha' => 'CHA'] as $key => $label) {
                if (isset($numbers[$key])) {
                    $out["Mod. $label"] = $mod($key);
                }
            }
            if ($ruleset !== 'saga') {
                $mastery = $numbers['proficiency'] ?? (isset($v['cr']) ? max(2, 1 + (int) ceil((float) $v['cr'] / 4)) : null);
                if ($mastery !== null) {
                    $out['Bonus de maîtrise'] = $v['proficiency'] ?? $mastery;
                }
                if (isset($numbers['dex'])) {
                    $out['Initiative'] = $mod('dex') + ($numbers['initiative_bonus'] ?? 0);
                }
                if (isset($v['spell_dc_override'])) {
                    $out['DD des sorts'] = $v['spell_dc_override'];
                } elseif ($mastery !== null && is_string($v['spell_ability'] ?? null) && isset($numbers[$v['spell_ability']])) {
                    $out['DD des sorts'] = 8 + $mod($v['spell_ability']) + $mastery;
                }
                $saves = [];
                foreach ($sheet['lists']['saves'] ?? [] as $save) {
                    $name = $save['name'] ?? null;
                    $bonus = $save['bonus'] ?? null;
                    if (is_string($name)) {
                        $saves[strtoupper(trim($name))] = is_int($bonus) || is_string($bonus) ? $bonus : null;
                    }
                }
                foreach (['FOR', 'DEX', 'CON', 'INT', 'SAG', 'CHA'] as $ability) {
                    if (isset($out["Mod. $ability"])) {
                        $out["JS $ability"] = $saves[$ability] ?? $out["Mod. $ability"];
                    }
                }
            }
        }
        if (in_array($ruleset, ['coc6', 'coc7'], true)) {
            $modern = $ruleset === 'coc7';
            if (isset($numbers['con'], $numbers['siz'])) {
                $sum = $numbers['con'] + $numbers['siz'];
                $out['PV maximum'] = $modern ? intdiv($sum, 10) : (int) ceil($sum / 2);
            }
            if (isset($numbers['pow'])) {
                $out['Santé mentale initiale'] = min(99, $numbers['pow'] * ($modern ? 1 : 5));
                $out['Points de magie maximum'] = $modern ? intdiv($numbers['pow'], 5) : $numbers['pow'];
            }
            if (isset($numbers['str'], $numbers['siz'])) {
                $sum = $numbers['str'] + $numbers['siz'];
                if ($modern) {
                    [$damage, $build] = match (true) {
                        $sum <= 64 => ['−2', -2], $sum <= 84 => ['−1', -1],
                        $sum <= 124 => ['0', 0], $sum <= 164 => ['+1D4', 1],
                        $sum <= 204 => ['+1D6', 2],
                        default => ['+'.(2 + intdiv($sum - 205, 80)).'D6', 3 + intdiv($sum - 205, 80)],
                    };
                    $out['Carrure'] = $v['build_override'] ?? $build;
                    $out['Bonus aux dégâts'] = $v['damage_bonus_override'] ?? $damage;
                } else {
                    $out['Bonus aux dégâts'] = match (true) {
                        $sum <= 12 => '−1D6', $sum <= 16 => '−1D4',
                        $sum <= 24 => '0', $sum <= 32 => '+1D4',
                        $sum <= 40 => '+1D6',
                        default => '+'.(2 + intdiv($sum - 41, 16)).'D6',
                    };
                }
            }
            if (isset($v['damage_bonus_override'])) {
                $out['Bonus aux dégâts'] = $v['damage_bonus_override'];
            }
            if (isset($v['move'])) {
                $out['Mouvement'] = $v['move'];
            } elseif ($modern && isset($numbers['str'], $numbers['dex'], $numbers['siz'])) {
                $base = match (true) {
                    $numbers['str'] < $numbers['siz'] && $numbers['dex'] < $numbers['siz'] => 7,
                    $numbers['str'] > $numbers['siz'] && $numbers['dex'] > $numbers['siz'] => 9,
                    default => 8,
                };
                $out['Mouvement'] = $base - max(0, min(5, intdiv($numbers['age'] ?? 0, 10) - 3));
            }
        }
        if ($ruleset === 'v5') {
            if (isset($numbers['stamina'])) {
                $out['Santé maximale'] = $numbers['stamina'] + 3;
            }
            if (isset($numbers['composure'], $numbers['resolve'])) {
                $out['Volonté maximale'] = $numbers['composure'] + $numbers['resolve'];
            }
        }
        if ($ruleset === 'eote' && isset($numbers['brawn'])) {
            $out['Encaissement'] = $numbers['brawn'] + ($numbers['soak_bonus'] ?? 0);
        }

        return $out;
    }

    /**
     * @param  Sheet  $sheet
     * @return Thresholds|null
     */
    public static function thresholds(array $sheet): ?array
    {
        if ($sheet['ruleset'] !== 'coc7') {
            return null;
        }

        $scores = array_intersect_key($sheet['values'], array_flip(['str', 'con', 'siz', 'dex', 'app', 'int', 'pow', 'edu', 'credit']));
        $format = fn ($n) => ['normal' => (int) $n, 'hard' => intdiv((int) $n, 2), 'extreme' => intdiv((int) $n, 5)];

        return [
            'values' => array_map($format, $scores),
            'skills' => array_map(fn ($skill) => isset($skill['percent']) ? $format($skill['percent']) : null, $sheet['lists']['skills'] ?? []),
        ];
    }

    /** @return list<string> */
    public static function essentialKeys(string $ruleset): array
    {
        $dnd = ['str', 'dex', 'con', 'int', 'wis', 'cha'];
        $coc = ['str', 'con', 'siz', 'dex', 'app', 'int', 'pow', 'edu'];
        $vampire = ['strength', 'dexterity', 'stamina', 'charisma', 'manipulation', 'intelligence', 'wits', 'humanity'];

        return match ($ruleset) {
            'dnd5e', 'dnd2024' => [...$dnd, 'ac', 'hp_max', 'speed', 'cr'],
            'coc6', 'coc7' => $coc,
            'v5' => [...$vampire, 'composure', 'resolve', 'hunger', 'blood_potency'],
            'v20' => [...$vampire, 'appearance', 'perception', 'health_max', 'willpower_max', 'blood_pool_max'],
            'eote' => ['brawn', 'agility', 'intellect', 'cunning', 'willpower', 'presence', 'wounds', 'strain', 'melee_defense', 'ranged_defense'],
            'saga' => [...$dnd, 'level', 'hp_max', 'reflex', 'fortitude', 'will', 'threshold'],
            'd6' => ['dexterity', 'knowledge', 'mechanical', 'perception', 'strength', 'technical'],
            default => throw new InvalidArgumentException("Édition de jeu inconnue : $ruleset"),
        };
    }

    /** @param Sheet $sheet */
    public static function requireCoreValues(array $sheet): void
    {
        $required = self::essentialKeys($sheet['ruleset']);
        $missing = array_diff($required, array_keys($sheet['values']));
        if ($missing !== []) {
            $fields = self::schema($sheet['ruleset'])['fields'];
            $labels = array_map(fn (string $key): string => $fields[$key]['label'], $missing);

            throw ValidationException::withMessages([
                'values' => 'Caractéristiques essentielles manquantes : '.implode(', ', $labels).'.',
            ]);
        }
    }

    /** @return PresentedSheet|null */
    public static function present(mixed $sheet): ?array
    {
        $ruleset = is_array($sheet) ? ($sheet['ruleset'] ?? null) : null;
        if (! is_string($ruleset) || ! collect(self::SYSTEMS)->contains(fn (array $editions) => isset($editions[$ruleset]))) {
            return null;
        }

        $schema = self::schema($ruleset);
        $values = is_array($sheet['values'] ?? null) ? $sheet['values'] : [];
        $lists = is_array($sheet['lists'] ?? null) ? $sheet['lists'] : [];
        $values = array_filter($values, function ($value, $key) use ($schema): bool {
            $field = $schema['fields'][$key] ?? null;

            return $field !== null && (is_string($value) || is_int($value))
                && (! isset($field['min']) || filter_var($value, FILTER_VALIDATE_INT) !== false)
                && (! isset($field['options']) || isset($field['options'][$value]));
        }, ARRAY_FILTER_USE_BOTH);
        $lists = array_map(
            fn ($rows) => is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [],
            array_intersect_key($lists, $schema['lists']),
        );
        $sheet = ['ruleset' => $ruleset, 'values' => $values, 'lists' => $lists];

        return [
            ...$sheet,
            'derived' => self::derived($sheet),
            'thresholds' => self::thresholds($sheet),
            'missingEssentials' => array_values(array_diff(
                self::essentialKeys($sheet['ruleset']),
                array_keys($sheet['values']),
            )),
        ];
    }
}

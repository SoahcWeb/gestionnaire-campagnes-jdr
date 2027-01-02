<?php

namespace App\Services;

use Illuminate\Support\Facades\Gate;

class AiDemo
{
    public const SCENARIOS = [
        'timeout' => [504, 'Le délai de génération est dépassé.'],
        'unavailable' => [503, 'Le fournisseur IA est temporairement indisponible.'],
        'credits' => [429, 'Vos crédits IA sont épuisés pour cette génération.'],
        'invalid' => [502, 'La réponse IA reçue est inexploitable.'],
    ];

    public static function enabled(): bool
    {
        return app()->environment('demo') && config('ai-operations.demo_enabled') === true;
    }

    public static function guard(): void
    {
        if (! app()->environment('demo')) {
            return;
        }

        abort_unless(self::enabled() && Gate::allows('access-administration'), 503, 'La génération IA est désactivée sur cet environnement. Vous pouvez continuer en mode manuel.');
        $scenario = request()->session()->get('ai_demo_scenario');
        if (! is_string($scenario) || ! isset(self::SCENARIOS[$scenario])) {
            abort(503, 'Choisissez un scénario dans l’administration avant de réessayer, ou continuez en mode manuel.');
        }

        [$status, $message] = self::SCENARIOS[$scenario];
        abort($status, "Simulation. $message Vous pouvez réessayer ou continuer en mode manuel.");
    }
}

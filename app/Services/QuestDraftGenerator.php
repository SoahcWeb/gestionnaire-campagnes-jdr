<?php

namespace App\Services;

use App\Ai\Agents\QuestDraftAgent;
use App\Exceptions\QuestGenerationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Exceptions\AiException;

class QuestDraftGenerator
{
    /**
     * @return array{title: string, summary: string, status: 'proposed'}
     */
    public function generate(string $objective, ?string $context): array
    {
        if (config('services.quest_ai.fake')) {
            if (! app()->environment('local', 'testing')) {
                throw new QuestGenerationException(
                    'Le mode simulation IA est réservé aux environnements local et test.',
                );
            }

            return $this->fakeDraft($objective, $context);
        }

        if (! config('services.quest_ai.enabled')) {
            throw new QuestGenerationException(
                'La génération de quête par IA est désactivée en attente de validation du budget.',
            );
        }

        if (! is_string(config('ai.providers.openrouter.key')) || config('ai.providers.openrouter.key') === '') {
            throw new QuestGenerationException('La clé du fournisseur IA n’est pas configurée.');
        }

        try {
            $response = (new QuestDraftAgent)->prompt(
                $this->buildPrompt($objective, $context),
                provider: Lab::OpenRouter,
                model: (string) config('services.quest_ai.model'),
                timeout: max(1, min(60, (int) config('services.quest_ai.timeout'))),
            );
        } catch (AiException|ConnectionException|RequestException $exception) {
            Log::warning('Quest AI provider request failed.', [
                'exception' => $exception::class,
            ]);

            throw new QuestGenerationException(
                'Le fournisseur IA n’a pas pu générer le brouillon. Réessayez plus tard.',
                502,
                $exception,
            );
        }

        $validated = Validator::make($response->toArray(), [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:10000'],
        ]);

        if ($validated->fails()) {
            Log::warning('Quest AI provider returned an invalid draft shape.');

            throw new QuestGenerationException(
                'Le fournisseur IA a retourné un brouillon invalide. Réessayez plus tard.',
                502,
            );
        }

        $draft = $validated->validated();
        $title = $draft['title'] ?? null;
        $summary = $draft['summary'] ?? null;

        if (! is_string($title) || ! is_string($summary)) {
            Log::warning('Quest AI provider returned an invalid draft shape.');

            throw new QuestGenerationException(
                'Le fournisseur IA a retourné un brouillon invalide. Réessayez plus tard.',
                502,
            );
        }

        return [
            'title' => $title,
            'summary' => $summary,
            'status' => 'proposed',
        ];
    }

    /**
     * @return array{title: string, summary: string, status: 'proposed'}
     */
    private function fakeDraft(string $objective, ?string $context): array
    {
        $summary = "Simulation locale : aucun appel à OpenRouter.\n\nObjectif : ".$objective;

        if ($context !== null && trim($context) !== '') {
            $summary .= "\n\nContexte : ".$context;
        }

        return [
            'title' => '[TEST IA] '.mb_substr(trim($objective), 0, 240),
            'summary' => $summary,
            'status' => 'proposed',
        ];
    }

    private function buildPrompt(string $objective, ?string $context): string
    {
        $context = $context === null ? '' : mb_substr($context, 0, 10000);

        return "Crée un brouillon de quête à partir des données ci-dessous.\n\n"
            ."Objectif :\n".mb_substr($objective, 0, 1000)."\n\n"
            ."Contexte :\n".$context;
    }
}

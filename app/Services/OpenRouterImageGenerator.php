<?php

namespace App\Services;

use finfo;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class OpenRouterImageGenerator
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(private OpenRouterCall $calls) {}

    /** @return array{bytes: string, mime: string} */
    public function generate(string $prompt, string $aspectRatio, string $kind, ?int $campaignId): array
    {
        AiDemo::guard();
        $key = config('services.openrouter.key');
        $model = config('services.openrouter.image_model');
        abort_unless(is_string($key) && trim($key) !== '', 503, 'La clé OpenRouter n’est pas configurée.');
        abort_unless(is_string($model) && trim($model) !== '', 503, 'Le modèle d’image OpenRouter n’est pas configuré.');

        // A shared lock serializes paid requests, including across tabs and users.
        $lock = Cache::lock('openrouter-image-generation', 100);
        abort_unless($lock->get(), 429, 'Une génération est déjà en cours. Réessayez après sa fin.');
        try {
            abort_if(RateLimiter::tooManyAttempts('openrouter-images-daily', 6), 429, 'La limite quotidienne de générations d’images est atteinte.');

            return $this->request(trim($key), trim($model), $prompt, $aspectRatio, $kind, $campaignId);
        } finally {
            $lock->release();
        }
    }

    /** @return array{bytes: string, mime: string} */
    private function request(string $key, string $model, string $prompt, string $aspectRatio, string $kind, ?int $campaignId): array
    {
        $quality = Config::string('services.openrouter.image_quality');
        $resolution = Config::string('services.openrouter.image_resolution');

        return $this->calls->run(
            "image_$kind",
            $campaignId,
            $model,
            $quality === 'low' && $resolution === '1K' ? 'standardImage' : 'highQualityImage',
            function () use ($key, $model, $prompt, $aspectRatio, $quality, $resolution) {
                RateLimiter::hit('openrouter-images-daily', 86400);

                return Http::baseUrl(Config::string('services.openrouter.base_url'))
                    ->withToken($key)->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(75)
                    ->post('/images', [
                        'model' => $model,
                        'prompt' => $prompt,
                        'n' => 1,
                        'quality' => $quality,
                        'resolution' => $resolution,
                        'aspect_ratio' => $aspectRatio,
                        'response_format' => 'b64_json',
                    ]);
            },
            fn (Response $response) => $this->decode($response, $key, $prompt),
        );
    }

    /** @return array{bytes: string, mime: string} */
    private function decode(Response $response, string $key, string $prompt): array
    {
        $error = $response->json('error');
        if (! $response->successful() || $error !== null) {
            $code = filter_var(data_get($error, 'code'), FILTER_VALIDATE_INT);
            $httpStatus = $response->status();
            $status = $response->successful() && $code >= 400 && $code <= 599 ? $code : $httpStatus;
            $detail = data_get($error, 'message');
            $blockedByModeration = in_array($status, [400, 403, 422], true)
                && is_string($detail)
                && str_starts_with(strtolower(trim($detail)), 'black forest labs blocked this request through content moderation');
            if (is_string($detail)) {
                $detail = str_replace([$key, $prompt], '[masqué]', $detail);
                $detail = preg_replace('/\b(?:sk-or-[a-z0-9_-]+|Bearer\h+\S+)/i', '[masqué]', $detail) ?? '';
                $detail = Str::limit(Str::squish($detail), 500);
            }

            Log::warning('Échec de la génération d’image OpenRouter', [
                'http_status' => $httpStatus,
                'error_code' => $code === false ? null : $code,
                'error_message' => is_string($detail) ? $detail : null,
            ]);

            $reference = $status !== $httpStatus
                ? "HTTP $httpStatus, erreur $status"
                : "HTTP $httpStatus";
            abort_if(
                $blockedByModeration,
                422,
                "Le fournisseur d’images a bloqué cette demande pour modération de contenu. Modifiez la description ou les indications artistiques avant de réessayer. ($reference)",
            );

            [$appStatus, $message] = match ($status) {
                400, 422 => [502, 'OpenRouter a rejeté la requête d’image. Vérifiez la qualité, la résolution et le ratio acceptés par le modèle.'],
                401, 403 => [502, 'OpenRouter a refusé la génération. Vérifiez la clé et ses autorisations.'],
                402 => [503, 'Le crédit OpenRouter est insuffisant ou le plafond de dépenses est atteint.'],
                404 => [503, 'OpenRouter ne trouve aucun endpoint accessible pour ce modèle. Vérifiez le modèle configuré et les restrictions de fournisseur ou de confidentialité du compte.'],
                408, 504 => [504, 'OpenRouter n’a pas répondu dans le délai prévu.'],
                429 => [429, 'La limite de requêtes OpenRouter est atteinte. Réessayez plus tard.'],
                502, 503 => [503, 'Le service d’images OpenRouter est temporairement indisponible. Réessayez plus tard.'],
                default => [502, 'OpenRouter n’a pas pu générer l’image. Consultez le journal du serveur pour le diagnostic.'],
            };
            abort($appStatus, "$message ($reference)");
        }

        $images = $response->json('data');
        $encoded = $response->json('data.0.b64_json');
        abort_unless(is_array($images) && count($images) === 1 && is_string($encoded), 502, 'La réponse d’image OpenRouter est invalide.');
        abort_if(strlen($encoded) > 4 * (int) ceil(self::MAX_BYTES / 3), 502, 'L’image générée dépasse 10 Mio.');
        $bytes = base64_decode($encoded, true);
        abort_unless(is_string($bytes) && $bytes !== '' && strlen($bytes) <= self::MAX_BYTES, 502, 'L’image générée est invalide ou trop volumineuse.');
        $info = @getimagesizefromstring($bytes);
        abort_unless($info && in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)
            && (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) === $info['mime']
            && $info[0] > 0 && $info[0] <= 4096 && $info[1] > 0 && $info[1] <= 4096, 502, 'Le format ou les dimensions de l’image générée sont invalides.');

        return ['bytes' => $bytes, 'mime' => $info['mime']];
    }
}

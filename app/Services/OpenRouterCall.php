<?php

namespace App\Services;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class OpenRouterCall
{
    public function __construct(private AiCredits $credits) {}

    /**
     * @template TResult
     *
     * @param  Closure(): Response  $send
     * @param  Closure(Response): TResult  $decode
     * @return TResult
     */
    public function run(string $kind, ?int $campaignId, string $model, string $rate, Closure $send, Closure $decode): mixed
    {
        AiDemo::guard();
        $userId = Auth::id();
        abort_unless(is_numeric($userId), 401);
        $call = $this->credits->reserve((int) $userId, $campaignId, $kind, $model, $rate);
        abort_unless($this->credits->markDispatched($call), 503, 'Cette réservation a expiré. Réessayez ou continuez en mode manuel.');
        $start = hrtime(true);
        $response = null;
        try {
            $response = $send();
            $duration = $this->duration($start);
            $result = $decode($response);
        } catch (Throwable $exception) {
            $this->credits->settle($call, $this->metrics($response, $duration ?? $this->duration($start)), $this->category($response, $exception));
            if ($exception instanceof ConnectionException) {
                abort(504, 'Impossible de joindre OpenRouter dans le délai prévu.');
            }

            throw $exception;
        }

        $this->credits->settle($call, $this->metrics($response, $duration), null);

        return $result;
    }

    private function duration(int|float $start): int
    {
        return (int) round((hrtime(true) - $start) / 1_000_000);
    }

    /** @return array<string, int|string|null> */
    private function metrics(?Response $response, int $duration): array
    {
        $cost = $response?->json('usage.cost');
        $provider = $response?->json('provider');
        $model = $this->identifier($response?->json('model'), 160);

        return [
            'duration_ms' => $duration,
            'input_tokens' => $this->tokens($response?->json('usage.prompt_tokens') ?? $response?->json('usage.input_tokens')),
            'output_tokens' => $this->tokens($response?->json('usage.completion_tokens') ?? $response?->json('usage.output_tokens')),
            'cost' => is_numeric($cost) && $cost >= 0 && $cost < 1_000_000_000_000 ? (string) $cost : null,
            'upstream_provider' => $this->identifier($provider, 120),
            ...($model !== null ? ['model' => $model] : []),
        ];
    }

    private function identifier(mixed $value, int $limit): ?string
    {
        // These metadata fields must be short identifiers, never arbitrary provider text.
        $key = config('services.openrouter.key');

        return is_string($value)
            && preg_match('/\A[a-z0-9._:\/() -]+\z/i', $value) === 1
            && (! is_string($key) || trim($key) === '' || ! str_contains($value, trim($key)))
            ? Str::limit($value, $limit, '')
            : null;
    }

    private function tokens(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }
        $tokens = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);

        return $tokens === false ? null : $tokens;
    }

    private function category(?Response $response, Throwable $error): string
    {
        if ($error instanceof ConnectionException) {
            return 'connection_or_timeout';
        }
        if ($response === null) {
            return 'request_error';
        }
        $code = $response->json('error.code') ?? $response->json('choices.0.error.code');
        $status = ! $response->successful() ? $response->status() : (is_numeric($code) ? (int) $code : null);

        return match (true) {
            $error instanceof HttpExceptionInterface && $error->getStatusCode() === 422 => 'content_rejected',
            $status === 402 => 'provider_credit',
            in_array($status, [408, 504], true) => 'timeout',
            $status === 429 => 'provider_rate_limit',
            $status >= 500 => 'provider_unavailable',
            $status >= 400, $response->json('error') !== null, $response->json('choices.0.error') !== null => 'provider_error',
            default => 'invalid_response',
        };
    }
}

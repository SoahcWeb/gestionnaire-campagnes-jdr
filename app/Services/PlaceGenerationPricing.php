<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;

class PlaceGenerationPricing
{
    /** @return array<string, mixed> */
    public function quote(): array
    {
        $textModel = $this->configured('model');
        $imageModel = $this->configured('image_model');
        $quality = $this->configured('image_quality');
        $resolution = $this->configured('image_resolution');
        $enabled = $this->configured('key') !== '';
        $text = Config::array('place-generation.text')[$textModel] ?? null;
        $image = Config::array('place-generation.images')[$imageModel] ?? null;
        $tokens = Config::array('place-generation.example_tokens');
        $cached = min($tokens['input'], $tokens['cached_input']);
        $textUsd = $text === null ? null : (
            ($tokens['input'] - $cached) * $text['input_per_million']
            + $cached * $text['cache_read_per_million']
            + $tokens['output'] * $text['output_per_million']
        ) / 1_000_000;
        $imageUsd = $image['usd_per_image'][$quality][$resolution] ?? null;
        $conversion = config('place-generation.credits_per_usd');
        $creditsPerUsd = is_numeric($conversion) && is_finite((float) $conversion) && (float) $conversion > 0
            ? (float) $conversion
            : null;

        return [
            'creditsPerUsd' => $creditsPerUsd,
            'manualCredits' => 0,
            'text' => $enabled && $textModel !== '' ? [
                'model' => $text['name'] ?? $textModel,
                'source' => $text['source'] ?? null,
                'rates' => $text === null ? null : [
                    'input' => $text['input_per_million'],
                    'output' => $text['output_per_million'],
                    'cachedInput' => $text['cache_read_per_million'],
                ],
                'tokens' => ['input' => $tokens['input'], 'output' => $tokens['output'], 'cachedInput' => $cached],
                'usd' => $textUsd,
                'credits' => $this->credits($textUsd, $creditsPerUsd),
            ] : null,
            'image' => $enabled && $imageModel !== '' ? [
                'model' => $image['name'] ?? $imageModel,
                'source' => $image['source'] ?? null,
                'quality' => $quality,
                'resolution' => $resolution,
                'usd' => $imageUsd,
                'credits' => $this->credits($imageUsd, $creditsPerUsd),
            ] : null,
        ];
    }

    private function configured(string $key): string
    {
        $value = config('services.openrouter.'.$key);

        return is_string($value) ? trim($value) : '';
    }

    private function credits(?float $usd, ?float $creditsPerUsd): ?float
    {
        if ($usd === null || $creditsPerUsd === null) {
            return null;
        }

        $credits = ceil($usd * $creditsPerUsd);

        return is_finite($credits) && $credits <= 9_007_199_254_740_991 ? $credits : null;
    }
}

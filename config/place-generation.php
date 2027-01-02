<?php

return [
    // OpenRouter public reference prices, verified 2026-12-25. USD.
    'text' => [
        'deepseek/deepseek-v4.1-flash-1017' => [
            'name' => 'DeepSeek V4.1 Flash 1017',
            'source' => 'https://openrouter.ai/deepseek/deepseek-v4.1-flash-1017',
            'input_per_million' => 0.04,
            'output_per_million' => 0.30,
            'cache_read_per_million' => 0.0111,
        ],
    ],
    'images' => [
        'black-forest-labs/flux-3-1-image' => [
            'name' => 'FLUX 3.1 Image',
            'source' => 'https://openrouter.ai/black-forest-labs/flux-3-1-image',
            'usd_per_image' => [
                'low' => ['1K' => 0.01125],
                'high' => ['4K' => 0.21],
            ],
        ],
    ],
    // Illustrative request, not a limit or a measurement of campaign data.
    'example_tokens' => ['input' => 5000, 'output' => 1500, 'cached_input' => 0],

    // Indicative conversion only. Application balances use the fixed ai-credits rates.
    'credits_per_usd' => env('PLACE_GENERATION_CREDITS_PER_USD'),
];

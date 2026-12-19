<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public API
    |--------------------------------------------------------------------------
    */
    'public_api' => [
        // Anonymous read requests allowed per minute per client IP.
        'rate_limit' => (int) env('PUBLIC_API_RATE_LIMIT', 120),
        // Browser/CDN cache lifetime for public GET responses (0 disables caching).
        'cache_seconds' => (int) env('PUBLIC_API_CACHE_SECONDS', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guest inquiry submission limits (per client IP)
    |--------------------------------------------------------------------------
    */
    'inquiries' => [
        'per_minute' => (int) env('INQUIRY_RATE_PER_MINUTE', 5),
        'per_hour' => (int) env('INQUIRY_RATE_PER_HOUR', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fixed website routes
    |--------------------------------------------------------------------------
    | Reserved canonical paths that no catalogue slug or redirect may claim.
    */
    'fixed_pages' => ['/', '/services', '/about', '/contact', '/blog', '/faqs'],

    'legal_slugs' => ['privacy-policy', 'terms-and-conditions', 'disclaimer'],

    /*
    |--------------------------------------------------------------------------
    | Approved in-project icon keys (frontend Icon component)
    |--------------------------------------------------------------------------
    */
    'icon_keys' => [
        'receipt', 'chart', 'edit', 'factory', 'food', 'shop', 'briefcase', 'id', 'card',
        'vote', 'basket', 'train', 'file', 'phone', 'message', 'mail', 'pin', 'clock',
        'shield', 'book', 'people', 'star',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin media uploads
    |--------------------------------------------------------------------------
    */
    'media' => [
        'max_kilobytes' => 2048,
        'max_dimension' => 4096,
    ],

];

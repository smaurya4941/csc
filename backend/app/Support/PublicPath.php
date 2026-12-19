<?php

namespace App\Support;

/**
 * Canonical relative website paths. The Next.js frontend owns the route shapes;
 * the API only ever emits relative paths, never externally supplied URLs.
 */
final class PublicPath
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public static function category(string $categorySlug): string
    {
        return "/services/{$categorySlug}";
    }

    public static function service(string $categorySlug, string $serviceSlug): string
    {
        return "/services/{$categorySlug}/{$serviceSlug}";
    }

    public static function blog(string $slug): string
    {
        return "/blog/{$slug}";
    }

    public static function legal(string $slug): string
    {
        return "/{$slug}";
    }

    /** @return list<string> */
    public static function reserved(): array
    {
        return array_merge(
            config('prachaar.fixed_pages'),
            array_map(self::legal(...), config('prachaar.legal_slugs')),
        );
    }

    /**
     * Normalize a user-supplied relative path for lookups: strips query/fragment,
     * lowercases, collapses duplicate and trailing slashes. Returns null when the
     * value is not a safe relative site path (absolute URLs, protocol-relative
     * values, backslashes, control characters, encoded traversal, over-length).
     */
    public static function normalize(string $path): ?string
    {
        $path = trim($path);
        $path = preg_split('/[?#]/', $path, 2)[0];

        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return null;
        }

        if (! preg_match('#^/[A-Za-z0-9\-._~/]*$#', $path)) {
            return null;
        }

        $segments = array_values(array_filter(explode('/', strtolower($path)), fn ($s) => $s !== ''));

        foreach ($segments as $segment) {
            if ($segment === '.' || $segment === '..') {
                return null;
            }
        }

        $normalized = '/'.implode('/', $segments);

        return strlen($normalized) <= 360 ? $normalized : null;
    }
}

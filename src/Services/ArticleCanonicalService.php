<?php

declare(strict_types=1);

namespace App\Services;

final class ArticleCanonicalService
{
    /** @var array<string, string>|null */
    private static ?array $map = null;

    /** @return array<string, string> */
    public static function map(): array
    {
        if (self::$map === null) {
            /** @var array<string, string> $loaded */
            $loaded = require dirname(__DIR__, 2) . '/config/article-canonicals.php';
            self::$map = $loaded;
        }

        return self::$map;
    }

    public static function isAlias(string $slug): bool
    {
        return isset(self::map()[$slug]);
    }

    public static function canonicalSlug(string $slug): string
    {
        $map = self::map();
        $seen = [];

        while (isset($map[$slug]) && !isset($seen[$slug])) {
            $seen[$slug] = true;
            $slug = $map[$slug];
        }

        return $slug;
    }

    /** @param list<\App\Models\BlogPost> $posts @return list<\App\Models\BlogPost> */
    public static function withoutAliases(array $posts): array
    {
        return array_values(array_filter(
            $posts,
            static fn ($post) => !self::isAlias($post->slug),
        ));
    }
}

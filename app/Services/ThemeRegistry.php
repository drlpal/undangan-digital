<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class ThemeRegistry
{
    public const CACHE_KEY = 'theme_registry:themes';

    public const CACHE_TTL_SECONDS = 3600;

    public const REQUIRED_FIELDS = [
        'theme_id',
        'display_name',
        'version',
        'category',
        'eligible_packages',
        'supports_no_photo',
        'demo_slug',
        'thumbnail_path',
        'is_active_in_catalog',
    ];

    public const VALID_CATEGORIES = [
        'editorial',
        'flat-vector',
        'adat-modern',
        'non-wedding',
        'seasonal',
    ];

    public const VALID_PACKAGES = [
        'essential',
        'signature',
        'exclusive',
    ];

    public function __construct(
        private readonly ?string $themesPath = null,
        private readonly int $cacheTtlSeconds = self::CACHE_TTL_SECONDS,
    ) {}

    /**
     * Return all valid registered themes excluding underscore-prefixed folders.
     *
     * @return Collection<int, array{
     *     theme_id: string,
     *     display_name: string,
     *     version: string,
     *     category: string,
     *     eligible_packages: array<int, string>,
     *     supports_no_photo: bool,
     *     demo_slug: string,
     *     thumbnail_path: string,
     *     is_active_in_catalog: bool,
     * }>
     */
    public function all(): Collection
    {
        /** @var array<int, array<string, mixed>> $themes */
        $themes = Cache::remember(
            $this->cacheKey(),
            $this->cacheTtlSeconds,
            fn (): array => $this->scanThemes(),
        );

        return collect($themes);
    }

    /**
     * Return only themes marked as active in the public catalog.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function activeInCatalog(): Collection
    {
        return $this->all()
            ->where('is_active_in_catalog', true)
            ->values();
    }

    /**
     * Find a single registered theme metadata array by theme_id.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $themeId): ?array
    {
        return $this->all()->firstWhere('theme_id', $themeId);
    }

    /**
     * Format themes as [theme_id => display_name] options for FilamentPHP Select dropdowns.
     *
     * @return array<string, string>
     */
    public function asSelectOptions(?string $packageTier = null, bool $onlyActiveInCatalog = false): array
    {
        $themes = $onlyActiveInCatalog ? $this->activeInCatalog() : $this->all();

        return $themes
            ->when(
                filled($packageTier),
                fn (Collection $collection) => $collection->filter(
                    fn (array $theme): bool => in_array($packageTier, $theme['eligible_packages'], true)
                )
            )
            ->pluck('display_name', 'theme_id')
            ->all();
    }

    /**
     * Clear the cached theme registry scan results.
     */
    public function clearCache(): void
    {
        Cache::forget($this->cacheKey());
    }

    private function themesPath(): string
    {
        return $this->themesPath ?? resource_path('views/themes');
    }

    private function cacheKey(): string
    {
        if ($this->themesPath === null) {
            return self::CACHE_KEY;
        }

        return self::CACHE_KEY.':'.md5($this->themesPath);
    }

    /**
     * Scan theme meta.json files on disk as plain arrays so cache stays safe with serializable_classes=false.
     *
     * @return array<int, array<string, mixed>>
     */
    private function scanThemes(): array
    {
        $pattern = rtrim($this->themesPath(), '/\\').DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'meta.json';
        $files = File::glob($pattern) ?: [];
        $themes = [];

        foreach ($files as $filePath) {
            $directoryName = basename(dirname($filePath));

            if (str_starts_with($directoryName, '_')) {
                continue;
            }

            $decoded = json_decode(File::get($filePath), true);

            if (! is_array($decoded) || ! $this->isValid($decoded)) {
                continue;
            }

            $themes[] = $decoded;
        }

        usort($themes, function (array $first, array $second): int {
            $nameComparison = strcasecmp($first['display_name'], $second['display_name']);

            if ($nameComparison !== 0) {
                return $nameComparison;
            }

            return strcmp($first['theme_id'], $second['theme_id']);
        });

        return $themes;
    }

    /**
     * Validate that a decoded meta.json payload contains all required fields with valid types.
     *
     * @param  array<string, mixed>  $meta
     */
    private function isValid(array $meta): bool
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            if (! array_key_exists($field, $meta)) {
                return false;
            }
        }

        if (! is_array($meta['eligible_packages']) || $meta['eligible_packages'] === []) {
            return false;
        }

        foreach ($meta['eligible_packages'] as $package) {
            if (! is_string($package) || ! in_array($package, self::VALID_PACKAGES, true)) {
                return false;
            }
        }

        return is_string($meta['theme_id']) && $meta['theme_id'] !== ''
            && is_string($meta['display_name']) && $meta['display_name'] !== ''
            && is_string($meta['version']) && $meta['version'] !== ''
            && in_array($meta['category'], self::VALID_CATEGORIES, true)
            && is_bool($meta['supports_no_photo'])
            && is_string($meta['demo_slug'])
            && is_string($meta['thumbnail_path'])
            && is_bool($meta['is_active_in_catalog']);
    }
}

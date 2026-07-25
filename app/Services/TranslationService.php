<?php

namespace App\Services;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class TranslationService
{
    public function __construct(
        private readonly TranslationRepositoryInterface $translations,
        private readonly TranslationExportCache $exportCache,
    ) {}

    public function create(array $data): Translation
    {
        $locale = $this->resolveLocale($data['locale']);
        $tagIds = $this->resolveTagIds($data['tags'] ?? []);

        $translation = $this->translations->create([
            'key' => $data['key'],
            'locale_id' => $locale->id,
            'content' => $data['content'],
        ], $tagIds);

        $this->exportCache->invalidate();

        return $translation;
    }

    public function update(int $id, array $data): Translation
    {
        $translation = $this->translations->findById($id);

        if ($translation === null) {
            throw (new ModelNotFoundException)->setModel(Translation::class, [$id]);
        }

        $attributes = [];

        if (array_key_exists('key', $data)) {
            $attributes['key'] = $data['key'];
        }

        if (array_key_exists('content', $data)) {
            $attributes['content'] = $data['content'];
        }

        if (array_key_exists('locale', $data)) {
            $attributes['locale_id'] = $this->resolveLocale($data['locale'])->id;
        }

        $tagIds = array_key_exists('tags', $data)
            ? $this->resolveTagIds($data['tags'] ?? [])
            : null;

        $updated = $this->translations->update($translation, $attributes, $tagIds);
        $this->exportCache->invalidate();

        return $updated;
    }

    public function view(int $id): Translation
    {
        $translation = $this->translations->findById($id);

        if ($translation === null) {
            throw (new ModelNotFoundException)->setModel(Translation::class, [$id]);
        }

        return $translation;
    }

    /**
     * @param  array{key?: string, content?: string, locale?: string, tags?: array<int, string>}  $filters
     */
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return $this->translations->search($filters, $perPage);
    }

    /**
     * JSON export for frontend apps (Vue, React, etc.).
     * Always returns the latest translations: writes bump a version that is
     * part of the cache key, so stale exports are never served.
     *
     * @param  array<int, string>|null  $tags
     * @return array{locale: string, tags: array<int, string>, version: int, generated_at: string, translations: array<string, string>}
     */
    public function export(string $localeCode, ?array $tags = null): array
    {
        $this->resolveLocale($localeCode);

        $normalizedTags = $tags === null
            ? null
            : array_values(array_unique(array_filter($tags)));

        if ($normalizedTags !== null) {
            sort($normalizedTags);
        }

        $cacheKey = $this->exportCache->key($localeCode, $normalizedTags);
        $ttl = (int) config('translations.export_cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($localeCode, $normalizedTags): array {
            $map = $this->translations->exportForLocale($localeCode, $normalizedTags);

            return [
                'locale' => $localeCode,
                'tags' => $normalizedTags ?? [],
                'version' => $this->exportCache->currentVersion(),
                'generated_at' => now()->toIso8601String(),
                'translations' => $map->all(),
            ];
        });
    }

    private function resolveLocale(string $code): Locale
    {
        $locale = Locale::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if ($locale === null) {
            throw ValidationException::withMessages([
                'locale' => ["Locale [{$code}] is invalid or inactive."],
            ]);
        }

        return $locale;
    }

    /**
     * @param  array<int, string>  $tagNames
     * @return array<int, int>
     */
    private function resolveTagIds(array $tagNames): array
    {
        $names = array_values(array_unique(array_filter($tagNames)));

        if ($names === []) {
            return [];
        }

        $existing = Tag::query()
            ->whereIn('name', $names)
            ->pluck('id', 'name');

        $missing = array_values(array_diff($names, $existing->keys()->all()));

        foreach ($missing as $name) {
            $tag = Tag::query()->firstOrCreate(['name' => $name]);
            $existing[$name] = $tag->id;
        }

        return $existing->values()->all();
    }
}

<?php

namespace App\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TranslationRepositoryInterface
{
    public function findById(int $id): ?Translation;

    public function create(array $attributes, array $tagIds = []): Translation;

    public function update(Translation $translation, array $attributes, ?array $tagIds = null): Translation;

    /**
     * @param  array{key?: string, content?: string, locale?: string, tags?: array<int, string>}  $filters
     */
    public function search(array $filters, int $perPage = 25): LengthAwarePaginator;

    /**
     * @param  array<int, string>|null  $tags
     * @return Collection<string, string>
     */
    public function exportForLocale(string $localeCode, ?array $tags = null): Collection;
}

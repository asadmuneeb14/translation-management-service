<?php

namespace App\Repositories;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function findById(int $id): ?Translation
    {
        return Translation::query()
            ->with(['locale:id,code,name', 'tags:id,name'])
            ->find($id);
    }

    public function create(array $attributes, array $tagIds = []): Translation
    {
        return DB::transaction(function () use ($attributes, $tagIds): Translation {
            $translation = Translation::query()->create($attributes);

            if ($tagIds !== []) {
                $translation->tags()->sync($tagIds);
            }

            return $translation->load(['locale:id,code,name', 'tags:id,name']);
        });
    }

    public function update(Translation $translation, array $attributes, ?array $tagIds = null): Translation
    {
        return DB::transaction(function () use ($translation, $attributes, $tagIds): Translation {
            $translation->fill($attributes);
            $translation->save();

            if ($tagIds !== null) {
                $translation->tags()->sync($tagIds);
            }

            return $translation->load(['locale:id,code,name', 'tags:id,name']);
        });
    }

    public function search(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Translation::query()
            ->with(['locale:id,code,name', 'tags:id,name'])
            ->select(['translations.id', 'translations.key', 'translations.locale_id', 'translations.content', 'translations.created_at', 'translations.updated_at']);

        if (! empty($filters['key'])) {
            $query->where('translations.key', 'like', $filters['key'].'%');
        }

        if (! empty($filters['content'])) {
            $query->where('translations.content', 'like', '%'.$filters['content'].'%');
        }

        if (! empty($filters['locale'])) {
            $query->whereHas('locale', function (Builder $builder) use ($filters): void {
                $builder->where('code', $filters['locale']);
            });
        }

        if (! empty($filters['tags']) && is_array($filters['tags'])) {
            $tags = array_values(array_filter($filters['tags']));

            if ($tags !== []) {
                $query->whereHas('tags', function (Builder $builder) use ($tags): void {
                    $builder->whereIn('name', $tags);
                });
            }
        }

        return $query
            ->orderBy('translations.key')
            ->paginate($perPage);
    }

    public function exportForLocale(string $localeCode, ?array $tags = null): Collection
    {
        $query = DB::table('translations')
            ->join('locales', 'locales.id', '=', 'translations.locale_id')
            ->where('locales.code', $localeCode)
            ->where('locales.is_active', true)
            ->select(['translations.key', 'translations.content']);

        if ($tags !== null && $tags !== []) {
            $query->whereExists(function ($exists) use ($tags): void {
                $exists->select(DB::raw('1'))
                    ->from('translation_tag')
                    ->join('tags', 'tags.id', '=', 'translation_tag.tag_id')
                    ->whereColumn('translation_tag.translation_id', 'translations.id')
                    ->whereIn('tags.name', $tags);
            });
        }

        return $query
            ->orderBy('translations.key')
            ->pluck('content', 'key');
    }
}

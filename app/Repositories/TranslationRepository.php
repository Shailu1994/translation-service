<?php

namespace App\Repositories;

use App\Models\Translation;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function findById(int $id): ?Translation
    {
        return Translation::query()
            ->with(['translationKey.tags', 'language:id,code,name'])
            ->find($id);
    }

    public function create(array $data): Translation
    {
        $translation = Translation::query()->create($data);

        return $this->findById($translation->id);
    }

    public function update(Translation $translation, array $data): Translation
    {
        $translation->update($data);

        return $this->findById($translation->id);
    }

    public function delete(Translation $translation): void
    {
        $translation->delete();
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Translation::query()
            ->select([
                'translations.id',
                'translations.translation_key_id',
                'translations.language_id',
                'translations.content',
                'translations.created_at',
                'translations.updated_at',
            ])
            ->join('translation_keys', 'translation_keys.id', '=', 'translations.translation_key_id')
            ->join('languages', 'languages.id', '=', 'translations.language_id');

        if (! empty($filters['locale'])) {
            $query->where('languages.code', $filters['locale']);
        }

        if (! empty($filters['key'])) {
            $query->where('translation_keys.key', 'like', '%'.$filters['key'].'%');
        }

        if (! empty($filters['content'])) {
            $query->where('translations.content', 'like', '%'.$filters['content'].'%');
        }

        if (! empty($filters['tags'])) {
            $tagSlugs = is_array($filters['tags'])
                ? $filters['tags']
                : explode(',', (string) $filters['tags']);

            $query->whereExists(function ($sub) use ($tagSlugs) {
                $sub->select(DB::raw(1))
                    ->from('translation_key_tag')
                    ->join('tags', 'tags.id', '=', 'translation_key_tag.tag_id')
                    ->whereColumn('translation_key_tag.translation_key_id', 'translation_keys.id')
                    ->whereIn('tags.slug', $tagSlugs);
            });
        }

        return $query
            ->with(['translationKey:id,key,description', 'translationKey.tags:id,slug,name', 'language:id,code,name'])
            ->orderByDesc('translations.updated_at')
            ->paginate($perPage);
    }

    public function exportForLocale(string $locale, array $tagSlugs = []): array
    {
        $query = DB::table('translations')
            ->join('translation_keys', 'translation_keys.id', '=', 'translations.translation_key_id')
            ->join('languages', 'languages.id', '=', 'translations.language_id')
            ->where('languages.code', $locale)
            ->where('languages.is_active', true);

        if ($tagSlugs !== []) {
            $query->whereExists(function ($sub) use ($tagSlugs) {
                $sub->select(DB::raw(1))
                    ->from('translation_key_tag')
                    ->join('tags', 'tags.id', '=', 'translation_key_tag.tag_id')
                    ->whereColumn('translation_key_tag.translation_key_id', 'translation_keys.id')
                    ->whereIn('tags.slug', $tagSlugs);
            });
        }

        return $query
            ->pluck('translations.content', 'translation_keys.key')
            ->all();
    }
}

<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Repositories\Contracts\ExportVersionRepositoryInterface;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationService
{
    public function __construct(
        private readonly TranslationRepositoryInterface $translationRepository,
        private readonly LanguageRepositoryInterface $languageRepository,
        private readonly TagRepositoryInterface $tagRepository,
        private readonly ExportVersionRepositoryInterface $exportVersionRepository,
    ) {}

    public function findById(int $id): ?Translation
    {
        return $this->translationRepository->findById($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Translation
    {
        return DB::transaction(function () use ($data) {
            $language = $this->languageRepository->findByCode($data['locale']);
            if ($language === null) {
                throw new \InvalidArgumentException("Locale '{$data['locale']}' is not supported.");
            }

            $translationKey = TranslationKey::query()->firstOrCreate(
                ['key' => $data['key']],
                ['description' => $data['description'] ?? null]
            );

            if (! empty($data['tags'])) {
                $tagIds = $this->tagRepository->findBySlugs($data['tags'])->pluck('id');
                $translationKey->tags()->syncWithoutDetaching($tagIds);
            }

            $translation = Translation::query()->updateOrCreate(
                [
                    'translation_key_id' => $translationKey->id,
                    'language_id' => $language->id,
                ],
                ['content' => $data['content']]
            );

            $this->exportVersionRepository->bumpVersion($language->code);

            return $this->translationRepository->findById($translation->id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Translation $translation, array $data): Translation
    {
        return DB::transaction(function () use ($translation, $data) {
            $localeCode = $translation->language->code;

            if (isset($data['content'])) {
                $translation = $this->translationRepository->update($translation, [
                    'content' => $data['content'],
                ]);
            }

            if (isset($data['key']) || isset($data['description']) || isset($data['tags'])) {
                $translationKey = $translation->translationKey;

                if (isset($data['key'])) {
                    $translationKey->update(['key' => $data['key']]);
                }

                if (array_key_exists('description', $data)) {
                    $translationKey->update(['description' => $data['description']]);
                }

                if (isset($data['tags'])) {
                    $tagIds = $this->tagRepository->findBySlugs($data['tags'])->pluck('id');
                    $translationKey->tags()->sync($tagIds);
                }
            }

            if (isset($data['locale'])) {
                $language = $this->languageRepository->findByCode($data['locale']);
                if ($language === null) {
                    throw new \InvalidArgumentException("Locale '{$data['locale']}' is not supported.");
                }

                if ($language->id !== $translation->language_id) {
                    $this->exportVersionRepository->bumpVersion($localeCode);
                    $localeCode = $language->code;
                    $translation = $this->translationRepository->update($translation, [
                        'language_id' => $language->id,
                    ]);
                }
            }

            $this->exportVersionRepository->bumpVersion($localeCode);

            return $this->translationRepository->findById($translation->id);
        });
    }

    public function delete(Translation $translation): void
    {
        DB::transaction(function () use ($translation) {
            $localeCode = $translation->language->code;
            $this->translationRepository->delete($translation);
            $this->exportVersionRepository->bumpVersion($localeCode);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->translationRepository->search($filters, $perPage);
    }

    /**
     * @param  array<int, string>  $tagSlugs
     * @return array{data: array<string, string>, version: int, etag: string}
     */
    public function export(string $locale, array $tagSlugs = []): array
    {
        $language = $this->languageRepository->findByCode($locale);
        if ($language === null || ! $language->is_active) {
            throw new \InvalidArgumentException("Locale '{$locale}' is not available.");
        }

        sort($tagSlugs);
        $version = $this->exportVersionRepository->getVersion($locale);
        $cacheKey = sprintf('export:%s:%s:v%d', $locale, implode(',', $tagSlugs), $version);

        $data = Cache::remember($cacheKey, 3600, function () use ($locale, $tagSlugs) {
            return $this->translationRepository->exportForLocale($locale, $tagSlugs);
        });

        $etag = md5($locale.'|'.implode(',', $tagSlugs).'|'.$version.'|'.count($data));

        return [
            'data' => $data,
            'version' => $version,
            'etag' => $etag,
        ];
    }

    public function createLanguage(array $data): Language
    {
        return $this->languageRepository->create($data);
    }

    public function listLanguages(): Collection
    {
        return $this->languageRepository->all();
    }

    public function createTag(array $data): Tag
    {
        return $this->tagRepository->create($data);
    }

    public function listTags(): Collection
    {
        return $this->tagRepository->all();
    }
}

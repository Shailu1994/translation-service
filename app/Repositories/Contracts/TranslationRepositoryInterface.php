<?php

namespace App\Repositories\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TranslationRepositoryInterface
{
    public function findById(int $id): ?Translation;

    public function create(array $data): Translation;

    public function update(Translation $translation, array $data): Translation;

    public function delete(Translation $translation): void;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<int, string>  $tagSlugs
     * @return array<string, string>
     */
    public function exportForLocale(string $locale, array $tagSlugs = []): array;
}

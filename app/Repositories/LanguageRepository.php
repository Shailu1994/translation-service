<?php

namespace App\Repositories;

use App\Models\Language;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use Illuminate\Support\Collection;

class LanguageRepository implements LanguageRepositoryInterface
{
    public function all(): Collection
    {
        return Language::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'is_active']);
    }

    public function findByCode(string $code): ?Language
    {
        return Language::query()->where('code', $code)->first();
    }

    public function create(array $data): Language
    {
        return Language::query()->create($data);
    }
}

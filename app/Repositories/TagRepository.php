<?php

namespace App\Repositories;

use App\Models\Tag;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Support\Collection;

class TagRepository implements TagRepositoryInterface
{
    public function all(): Collection
    {
        return Tag::query()
            ->orderBy('slug')
            ->get(['id', 'slug', 'name']);
    }

    public function findBySlug(string $slug): ?Tag
    {
        return Tag::query()->where('slug', $slug)->first();
    }

    public function create(array $data): Tag
    {
        return Tag::query()->create($data);
    }

    public function findBySlugs(array $slugs): Collection
    {
        if ($slugs === []) {
            return collect();
        }

        return Tag::query()
            ->whereIn('slug', $slugs)
            ->get(['id', 'slug', 'name']);
    }
}

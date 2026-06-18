<?php

namespace App\Repositories\Contracts;

use App\Models\Tag;
use Illuminate\Support\Collection;

interface TagRepositoryInterface
{
    public function all(): Collection;

    public function findBySlug(string $slug): ?Tag;

    public function create(array $data): Tag;

    /**
     * @param  array<int, string>  $slugs
     * @return Collection<int, Tag>
     */
    public function findBySlugs(array $slugs): Collection;
}

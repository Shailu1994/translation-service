<?php

namespace App\Repositories\Contracts;

interface ExportVersionRepositoryInterface
{
    public function bumpVersion(string $locale): int;

    public function getVersion(string $locale): int;
}

<?php

namespace App\Repositories;

use App\Models\ExportVersion;
use App\Repositories\Contracts\ExportVersionRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ExportVersionRepository implements ExportVersionRepositoryInterface
{
    public function bumpVersion(string $locale): int
    {
        return (int) DB::transaction(function () use ($locale) {
            $record = ExportVersion::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['locale' => $locale],
                    ['version' => 0, 'last_updated_at' => now()]
                );

            $record->increment('version');
            $record->update(['last_updated_at' => now()]);

            return (int) $record->fresh()->version;
        });
    }

    public function getVersion(string $locale): int
    {
        return (int) ExportVersion::query()
            ->where('locale', $locale)
            ->value('version') ?? 0;
    }
}

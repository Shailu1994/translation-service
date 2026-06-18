<?php

namespace Tests\Unit;

use App\Repositories\ExportVersionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportVersionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_bump_version_increments_monotonically(): void
    {
        $repository = app(ExportVersionRepository::class);

        $first = $repository->bumpVersion('en');
        $second = $repository->bumpVersion('en');

        $this->assertSame(1, $first);
        $this->assertSame(2, $second);
        $this->assertSame(2, $repository->getVersion('en'));
    }
}

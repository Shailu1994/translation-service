<?php

namespace Tests\Feature;

use Tests\TestCase;

class PerformanceTest extends TestCase
{
    public function test_translation_list_responds_within_threshold(): void
    {
        $start = microtime(true);

        $this->actingAsApiUser()
            ->getJson('/api/translations?locale=en')
            ->assertOk();

        $durationMs = (microtime(true) - $start) * 1000;
        $this->assertLessThan(200, $durationMs, "List took {$durationMs}ms, expected < 200ms");
    }

    public function test_translation_search_responds_within_threshold(): void
    {
        $start = microtime(true);

        $this->actingAsApiUser()
            ->getJson('/api/translations?key=welcome&tags=web')
            ->assertOk();

        $durationMs = (microtime(true) - $start) * 1000;
        $this->assertLessThan(200, $durationMs, "Search took {$durationMs}ms, expected < 200ms");
    }

    public function test_translation_create_responds_within_threshold(): void
    {
        $start = microtime(true);

        $this->actingAsApiUser()
            ->postJson('/api/translations', [
                'key' => 'perf.create.key',
                'locale' => 'en',
                'content' => 'Fast create test',
                'tags' => ['web'],
            ])
            ->assertCreated();

        $durationMs = (microtime(true) - $start) * 1000;
        $this->assertLessThan(200, $durationMs, "Create took {$durationMs}ms, expected < 200ms");
    }
}

<?php

namespace Tests\Feature;

use App\Models\ExportVersion;
use App\Models\Translation;
use App\Services\TranslationService;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    public function test_export_returns_translations_for_locale(): void
    {
        $response = $this->getJson('/api/export/en');

        $response->assertOk()
            ->assertJsonStructure(['locale', 'tags', 'version', 'translations'])
            ->assertJsonPath('locale', 'en')
            ->assertHeader('ETag')
            ->assertHeader('Cache-Control')
            ->assertHeader('X-Export-Version');

        $this->assertArrayHasKey('welcome.message', $response->json('translations'));
    }

    public function test_export_filters_by_tags(): void
    {
        $response = $this->getJson('/api/export/en?tags=mobile');

        $response->assertOk();
        $this->assertArrayHasKey('button.submit', $response->json('translations'));
        $this->assertArrayNotHasKey('welcome.message', $response->json('translations'));
    }

    public function test_export_returns_not_found_for_invalid_locale(): void
    {
        $this->getJson('/api/export/xx')->assertNotFound();
    }

    public function test_export_returns_304_when_etag_matches(): void
    {
        $first = $this->getJson('/api/export/en');
        $etag = $first->headers->get('ETag');

        $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/export/en')
            ->assertStatus(304);
    }

    public function test_export_reflects_updates_after_translation_change(): void
    {
        $translation = Translation::query()
            ->whereHas('language', fn ($q) => $q->where('code', 'en'))
            ->whereHas('translationKey', fn ($q) => $q->where('key', 'welcome.message'))
            ->firstOrFail();

        $beforeVersion = ExportVersion::query()->where('locale', 'en')->value('version') ?? 0;

        $this->actingAsApiUser()
            ->putJson("/api/translations/{$translation->id}", [
                'content' => 'Updated welcome message',
            ])
            ->assertOk();

        $afterVersion = ExportVersion::query()->where('locale', 'en')->value('version');
        $this->assertGreaterThan($beforeVersion, $afterVersion);

        $this->getJson('/api/export/en')
            ->assertOk()
            ->assertJsonFragment(['welcome.message' => 'Updated welcome message']);
    }

    public function test_export_endpoint_responds_within_performance_threshold(): void
    {
        $service = app(TranslationService::class);

        for ($i = 0; $i < 500; $i++) {
            $service->create([
                'key' => "perf.key.{$i}",
                'locale' => 'en',
                'content' => "Performance test content {$i}",
                'tags' => ['web'],
            ]);
        }

        $start = microtime(true);
        $response = $this->getJson('/api/export/en?tags=web');
        $durationMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        $this->assertLessThan(500, $durationMs, "Export took {$durationMs}ms, expected < 500ms");
    }
}

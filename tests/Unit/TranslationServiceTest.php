<?php

namespace Tests\Unit;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Repositories\ExportVersionRepository;
use App\Repositories\TranslationRepository;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_create_translation_persists_record_and_bumps_export_version(): void
    {
        $service = app(TranslationService::class);

        $translation = $service->create([
            'key' => 'unit.test.key',
            'locale' => 'en',
            'content' => 'Unit test content',
            'tags' => ['web'],
        ]);

        $this->assertSame('unit.test.key', $translation->translationKey->key);
        $this->assertSame('en', $translation->language->code);
        $this->assertGreaterThan(0, app(ExportVersionRepository::class)->getVersion('en'));
    }

    public function test_export_returns_key_value_map(): void
    {
        $service = app(TranslationService::class);

        $service->create([
            'key' => 'export.unit.key',
            'locale' => 'en',
            'content' => 'Export value',
            'tags' => ['mobile'],
        ]);

        $export = $service->export('en', ['mobile']);

        $this->assertArrayHasKey('export.unit.key', $export['data']);
        $this->assertSame('Export value', $export['data']['export.unit.key']);
    }

    public function test_translation_repository_search_filters_by_content(): void
    {
        $repository = app(TranslationRepository::class);

        $language = Language::query()->where('code', 'en')->firstOrFail();
        $key = TranslationKey::query()->create(['key' => 'search.content.key']);
        $key->tags()->attach(Tag::query()->where('slug', 'web')->firstOrFail()->id);

        $repository->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
            'content' => 'Unique searchable phrase xyz',
        ]);

        $results = $repository->search(['content' => 'Unique searchable'], 15);

        $this->assertGreaterThanOrEqual(1, $results->total());
    }
}

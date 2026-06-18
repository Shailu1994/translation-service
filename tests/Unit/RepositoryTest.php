<?php

namespace Tests\Unit;

use App\Repositories\LanguageRepository;
use App\Repositories\TagRepository;
use App\Repositories\TranslationRepository;
use Tests\TestCase;

class RepositoryTest extends TestCase
{
    public function test_language_repository_lists_active_languages(): void
    {
        $languages = app(LanguageRepository::class)->all();

        $this->assertTrue($languages->contains('code', 'en'));
        $this->assertTrue($languages->contains('code', 'fr'));
    }

    public function test_tag_repository_finds_by_slugs(): void
    {
        $tags = app(TagRepository::class)->findBySlugs(['web', 'mobile']);

        $this->assertCount(2, $tags);
    }

    public function test_translation_repository_export_for_locale(): void
    {
        $data = app(TranslationRepository::class)->exportForLocale('en');

        $this->assertArrayHasKey('welcome.message', $data);
    }

    public function test_translation_repository_export_filters_by_tags(): void
    {
        $all = app(TranslationRepository::class)->exportForLocale('en');
        $mobile = app(TranslationRepository::class)->exportForLocale('en', ['mobile']);

        $this->assertGreaterThan(count($mobile), count($all));
    }
}

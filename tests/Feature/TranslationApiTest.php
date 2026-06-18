<?php

namespace Tests\Feature;

use App\Models\Translation;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    public function test_can_list_translations(): void
    {
        $response = $this->actingAsApiUser()
            ->getJson('/api/translations');

        $response->assertOk()
            ->assertJsonStructure(['data' => [['id', 'key', 'locale', 'content', 'tags']]]);
    }

    public function test_can_search_translations_by_key(): void
    {
        $response = $this->actingAsApiUser()
            ->getJson('/api/translations?key=welcome');

        $response->assertOk();
        $this->assertNotEmpty($response->json('data'));
        $this->assertStringContainsString('welcome', $response->json('data.0.key'));
    }

    public function test_can_search_translations_by_locale(): void
    {
        $response = $this->actingAsApiUser()
            ->getJson('/api/translations?locale=fr');

        $response->assertOk();
        foreach ($response->json('data') as $item) {
            $this->assertSame('fr', $item['locale']);
        }
    }

    public function test_can_search_translations_by_tag(): void
    {
        $response = $this->actingAsApiUser()
            ->getJson('/api/translations?tags=mobile');

        $response->assertOk();
        $this->assertNotEmpty($response->json('data'));
    }

    public function test_can_create_translation(): void
    {
        $response = $this->actingAsApiUser()
            ->postJson('/api/translations', [
                'key' => 'test.new.key',
                'locale' => 'en',
                'content' => 'New content',
                'description' => 'Test description',
                'tags' => ['web'],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.key', 'test.new.key')
            ->assertJsonPath('data.content', 'New content');
    }

    public function test_can_view_single_translation(): void
    {
        $translation = Translation::query()->firstOrFail();

        $this->actingAsApiUser()
            ->getJson("/api/translations/{$translation->id}")
            ->assertOk()
            ->assertJsonPath('id', $translation->id);
    }

    public function test_can_update_translation(): void
    {
        $translation = Translation::query()->firstOrFail();

        $this->actingAsApiUser()
            ->putJson("/api/translations/{$translation->id}", [
                'content' => 'Updated content',
            ])
            ->assertOk()
            ->assertJsonPath('content', 'Updated content');
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::query()->firstOrFail();

        $this->actingAsApiUser()
            ->deleteJson("/api/translations/{$translation->id}")
            ->assertOk();

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_list_and_create_languages(): void
    {
        $this->actingAsApiUser()
            ->getJson('/api/languages')
            ->assertOk()
            ->assertJsonFragment(['code' => 'en']);

        $this->actingAsApiUser()
            ->postJson('/api/languages', [
                'code' => 'de',
                'name' => 'German',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'de');
    }

    public function test_can_list_and_create_tags(): void
    {
        $this->actingAsApiUser()
            ->getJson('/api/tags')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'web']);

        $this->actingAsApiUser()
            ->postJson('/api/tags', [
                'slug' => 'tablet',
                'name' => 'Tablet',
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'tablet');
    }
}

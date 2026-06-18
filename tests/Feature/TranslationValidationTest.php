<?php

namespace Tests\Feature;

use Tests\TestCase;

class TranslationValidationTest extends TestCase
{
    public function test_create_translation_requires_valid_locale(): void
    {
        $this->actingAsApiUser()
            ->postJson('/api/translations', [
                'key' => 'invalid.locale.key',
                'locale' => 'invalid',
                'content' => 'Test',
            ])
            ->assertUnprocessable();
    }

    public function test_show_returns_not_found_for_missing_translation(): void
    {
        $this->actingAsApiUser()
            ->getJson('/api/translations/99999')
            ->assertNotFound();
    }

    public function test_search_by_content_returns_results(): void
    {
        $response = $this->actingAsApiUser()
            ->getJson('/api/translations?content=Welcome');

        $response->assertOk();
        $this->assertNotEmpty($response->json('data'));
    }
}

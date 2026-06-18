<?php

namespace Database\Factories;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    public function definition(): array
    {
        return [
            'translation_key_id' => TranslationKey::factory(),
            'language_id' => Language::factory(),
            'content' => fake()->sentence(),
        ];
    }

    public function withTags(array $slugs = ['web']): static
    {
        return $this->afterCreating(function (Translation $translation) use ($slugs) {
            $tagIds = Tag::query()->whereIn('slug', $slugs)->pluck('id');
            $translation->translationKey->tags()->syncWithoutDetaching($tagIds);
        });
    }
}

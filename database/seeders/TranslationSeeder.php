<?php

namespace Database\Seeders;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Database\Seeder;

class TranslationSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'French'],
            ['code' => 'es', 'name' => 'Spanish'],
        ];

        foreach ($languages as $language) {
            Language::query()->firstOrCreate(
                ['code' => $language['code']],
                ['name' => $language['name'], 'is_active' => true]
            );
        }

        $tags = [
            ['slug' => 'mobile', 'name' => 'Mobile'],
            ['slug' => 'desktop', 'name' => 'Desktop'],
            ['slug' => 'web', 'name' => 'Web'],
        ];

        foreach ($tags as $tag) {
            Tag::query()->firstOrCreate(['slug' => $tag['slug']], ['name' => $tag['name']]);
        }

        $samples = [
            [
                'key' => 'welcome.message',
                'description' => 'Welcome banner text',
                'tags' => ['web', 'desktop'],
                'translations' => [
                    'en' => 'Welcome to our application',
                    'fr' => 'Bienvenue dans notre application',
                    'es' => 'Bienvenido a nuestra aplicación',
                ],
            ],
            [
                'key' => 'button.submit',
                'description' => 'Submit button label',
                'tags' => ['mobile', 'web'],
                'translations' => [
                    'en' => 'Submit',
                    'fr' => 'Soumettre',
                    'es' => 'Enviar',
                ],
            ],
            [
                'key' => 'nav.home',
                'description' => 'Navigation home link',
                'tags' => ['mobile', 'desktop', 'web'],
                'translations' => [
                    'en' => 'Home',
                    'fr' => 'Accueil',
                    'es' => 'Inicio',
                ],
            ],
        ];

        $languageMap = Language::query()->pluck('id', 'code');
        $tagMap = Tag::query()->pluck('id', 'slug');

        foreach ($samples as $sample) {
            $translationKey = TranslationKey::query()->firstOrCreate(
                ['key' => $sample['key']],
                ['description' => $sample['description']]
            );

            $translationKey->tags()->sync(
                collect($sample['tags'])->map(fn (string $slug) => $tagMap[$slug])->all()
            );

            foreach ($sample['translations'] as $locale => $content) {
                Translation::query()->updateOrCreate(
                    [
                        'translation_key_id' => $translationKey->id,
                        'language_id' => $languageMap[$locale],
                    ],
                    ['content' => $content]
                );
            }
        }

        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin User', 'password' => 'password123']
        );
    }
}

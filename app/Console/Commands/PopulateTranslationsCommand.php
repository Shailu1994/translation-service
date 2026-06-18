<?php

namespace App\Console\Commands;

use App\Models\Language;
use App\Models\Tag;
use App\Repositories\Contracts\ExportVersionRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PopulateTranslationsCommand extends Command
{
    protected $signature = 'translations:populate
                            {--count=100000 : Number of translation records to create}
                            {--chunk=1000 : Batch insert size}';

    protected $description = 'Populate the database with translation records for performance testing';

    public function handle(): int
    {
        $count = (int) $this->option('count');
        $chunkSize = (int) $this->option('chunk');

        if ($count < 1) {
            $this->error('Count must be at least 1.');

            return self::FAILURE;
        }

        $this->ensureBaseData();

        $languageIds = Language::query()->where('is_active', true)->pluck('id', 'code');
        $tagIds = Tag::query()->pluck('id')->all();

        if ($languageIds->isEmpty()) {
            $this->error('No active languages found. Run db:seed first.');

            return self::FAILURE;
        }

        $this->info("Creating {$count} translations across {$languageIds->count()} locale(s)...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $existingKeys = (int) DB::table('translation_keys')->count();
        $now = now()->toDateTimeString();
        $created = 0;

        while ($created < $count) {
            $batchSize = min($chunkSize, $count - $created);
            DB::transaction(function () use ($batchSize, $existingKeys, $created, $languageIds, $tagIds, $now, &$bar) {
                $keyRows = [];
                $translationRows = [];
                $pivotRows = [];

                for ($i = 0; $i < $batchSize; $i++) {
                    $index = $existingKeys + $created + $i + 1;
                    $keyRows[] = [
                        'key' => "generated.key.{$index}",
                        'description' => "Auto-generated translation key {$index}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('translation_keys')->insert($keyRows);

                $insertedKeys = DB::table('translation_keys')
                    ->where('key', 'like', 'generated.key.%')
                    ->orderByDesc('id')
                    ->limit($batchSize)
                    ->get(['id', 'key']);

                foreach ($insertedKeys as $keyRow) {
                    $tagId = $tagIds[array_rand($tagIds)];
                    $pivotRows[] = [
                        'translation_key_id' => $keyRow->id,
                        'tag_id' => $tagId,
                    ];

                    foreach ($languageIds as $code => $languageId) {
                        $translationRows[] = [
                            'translation_key_id' => $keyRow->id,
                            'language_id' => $languageId,
                            'content' => "Translation for {$keyRow->key} in {$code}",
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                DB::table('translation_key_tag')->insertOrIgnore($pivotRows);
                DB::table('translations')->insert($translationRows);
            });

            $created += $batchSize;
            $bar->advance($batchSize);
        }

        $bar->finish();
        $this->newLine(2);

        foreach ($languageIds->keys() as $locale) {
            app(ExportVersionRepositoryInterface::class)->bumpVersion($locale);
        }

        $this->info("Successfully created {$count} translation keys with locale variants.");

        return self::SUCCESS;
    }

    private function ensureBaseData(): void
    {
        if (Language::query()->exists()) {
            return;
        }

        $this->call('db:seed', ['--class' => 'Database\\Seeders\\TranslationSeeder']);
    }
}

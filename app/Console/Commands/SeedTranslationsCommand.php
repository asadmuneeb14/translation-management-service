<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Services\TranslationExportCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTranslationsCommand extends Command
{
    protected $signature = 'translations:seed
                            {--count=100000 : Number of translation rows to insert}
                            {--chunk=1000 : Insert batch size}
                            {--skip-reference-seed : Skip locale/tag seeders (testing)}';

    protected $description = 'Populate the database with 100k+ translation records for scalability testing';

    public function handle(TranslationExportCache $exportCache): int
    {
        $count = max(1, (int) $this->option('count'));
        $chunk = max(100, (int) $this->option('chunk'));

        if (! $this->option('skip-reference-seed')) {
            $this->callSilent('db:seed', ['--class' => 'Database\\Seeders\\LocaleSeeder']);
            $this->callSilent('db:seed', ['--class' => 'Database\\Seeders\\TagSeeder']);
        }

        $localeIds = Locale::query()->pluck('id', 'code');
        $tagIds = Tag::query()->pluck('id')->all();

        if ($localeIds->isEmpty() || $tagIds === []) {
            $this->error('Locales/tags missing. Run db:seed first.');

            return self::FAILURE;
        }

        $this->info("Seeding {$count} translations in chunks of {$chunk}...");
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $now = now()->toDateTimeString();
        $inserted = 0;

        while ($inserted < $count) {
            $batchSize = min($chunk, $count - $inserted);
            $rows = [];
            $keys = [];

            for ($i = 0; $i < $batchSize; $i++) {
                $n = $inserted + $i + 1;
                $key = 'seed.key.'.$n;
                $localeId = $localeIds->values()[$n % $localeIds->count()];

                $rows[] = [
                    'key' => $key,
                    'locale_id' => $localeId,
                    'content' => 'Seeded translation content #'.$n,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $keys[] = $key;
            }

            DB::table('translations')->insert($rows);

            $created = Translation::query()
                ->whereIn('key', $keys)
                ->pluck('id')
                ->all();

            $pivot = [];
            foreach ($created as $translationId) {
                $pivot[] = [
                    'translation_id' => $translationId,
                    'tag_id' => $tagIds[array_rand($tagIds)],
                ];
            }

            if ($pivot !== []) {
                DB::table('translation_tag')->insert($pivot);
            }

            $inserted += $batchSize;
            $bar->advance($batchSize);
        }

        $bar->finish();
        $this->newLine(2);

        $exportCache->invalidate();
        $this->info('Done. Export cache version bumped so JSON export returns fresh data.');

        return self::SUCCESS;
    }
}

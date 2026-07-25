<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_endpoint_responds_under_500ms_for_large_dataset(): void
    {
        Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Tag::query()->create(['name' => 'web']);

        Sanctum::actingAs(User::factory()->create());

        // Keep CI/runtime reasonable while still exercising bulk export path.
        Artisan::call('translations:seed', ['--count' => 5000, '--chunk' => 1000]);

        // Warm cache once, then measure a realistic hot-path export call.
        $this->getJson('/api/export/en')->assertOk();

        $start = hrtime(true);
        $response = $this->getJson('/api/export/en');
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        $response->assertOk()
            ->assertJsonPath('locale', 'en');

        $this->assertLessThan(
            500,
            $elapsedMs,
            "Export took {$elapsedMs}ms (target < 500ms)"
        );
    }

    public function test_search_endpoint_responds_under_200ms(): void
    {
        $locale = Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Tag::query()->create(['name' => 'web']);
        Sanctum::actingAs(User::factory()->create());

        $now = now()->toDateTimeString();
        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $rows[] = [
                'key' => 'perf.key.'.$i,
                'locale_id' => $locale->id,
                'content' => 'Content '.$i,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('translations')->insert($rows);

        $start = hrtime(true);
        $response = $this->getJson('/api/translations?key=perf.key.1');
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        $response->assertOk();
        $this->assertLessThan(200, $elapsedMs, "Search took {$elapsedMs}ms (target < 200ms)");
    }
}

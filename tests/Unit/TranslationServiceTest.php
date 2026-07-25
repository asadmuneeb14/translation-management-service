<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Translation;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_persists_translation_and_tags(): void
    {
        Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);

        $service = $this->app->make(TranslationService::class);
        $translation = $service->create([
            'key' => 'nav.home',
            'locale' => 'en',
            'content' => 'Home',
            'tags' => ['desktop'],
        ]);

        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'key' => 'nav.home',
            'content' => 'Home',
        ]);
        $this->assertTrue($translation->tags->contains('name', 'desktop'));
    }

    public function test_export_rejects_unknown_locale(): void
    {
        $this->expectException(ValidationException::class);

        $this->app->make(TranslationService::class)->export('zz');
    }

    public function test_export_builds_key_value_map(): void
    {
        $locale = Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Translation::query()->create([
            'key' => 'a.b',
            'locale_id' => $locale->id,
            'content' => 'Value',
        ]);

        $export = $this->app->make(TranslationService::class)->export('en');

        $this->assertSame('en', $export['locale']);
        $this->assertSame(['a.b' => 'Value'], $export['translations']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use App\Services\TranslationExportCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationExportAdvancedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Tag::query()->create(['name' => 'web']);
        Tag::query()->create(['name' => 'mobile']);
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_export_accepts_comma_separated_tags_and_filters(): void
    {
        $locale = Locale::query()->where('code', 'en')->firstOrFail();
        $web = Tag::query()->where('name', 'web')->firstOrFail();
        $mobile = Tag::query()->where('name', 'mobile')->firstOrFail();

        $webOnly = Translation::query()->create([
            'key' => 'only.web',
            'locale_id' => $locale->id,
            'content' => 'Web',
        ]);
        $webOnly->tags()->attach($web->id);

        $mobileOnly = Translation::query()->create([
            'key' => 'only.mobile',
            'locale_id' => $locale->id,
            'content' => 'Mobile',
        ]);
        $mobileOnly->tags()->attach($mobile->id);

        $response = $this->getJson('/api/export/en?tags=web');

        $response->assertOk();
        $translations = $response->json('translations');
        $this->assertSame('Web', $translations['only.web']);
        $this->assertArrayNotHasKey('only.mobile', $translations);
        $this->assertSame(['web'], $response->json('tags'));
    }

    public function test_export_returns_304_when_etag_matches(): void
    {
        $locale = Locale::query()->where('code', 'en')->firstOrFail();
        Translation::query()->create([
            'key' => 'etag.key',
            'locale_id' => $locale->id,
            'content' => 'Value',
        ]);

        $first = $this->getJson('/api/export/en');
        $etag = $first->headers->get('ETag');

        $this->getJson('/api/export/en', ['If-None-Match' => $etag])
            ->assertStatus(304);
    }

    public function test_export_includes_cdn_headers_when_enabled(): void
    {
        config([
            'translations.cdn.enabled' => true,
            'translations.cdn.url' => 'https://cdn.example.com/api',
            'translations.cdn.cache_control' => 'public, max-age=0, must-revalidate',
        ]);

        $locale = Locale::query()->where('code', 'en')->firstOrFail();
        Translation::query()->create([
            'key' => 'cdn.key',
            'locale_id' => $locale->id,
            'content' => 'CDN',
        ]);

        $this->getJson('/api/export/en')
            ->assertOk()
            ->assertHeader('CDN-Cache-Control', 'public, max-age=0, must-revalidate')
            ->assertHeader('X-CDN-URL', 'https://cdn.example.com/api/export/en')
            ->assertHeader('ETag');
    }

    public function test_export_cache_version_changes_etag(): void
    {
        $cache = $this->app->make(TranslationExportCache::class);
        $before = $cache->etag('en', ['web']);
        $cache->invalidate();
        $this->assertNotSame($before, $cache->etag('en', ['web']));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use App\Services\TranslationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationServiceEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Locale::query()->create(['code' => 'fr', 'name' => 'French', 'is_active' => true]);
        Tag::query()->create(['name' => 'web']);
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_update_can_change_key_locale_and_clear_tags(): void
    {
        $service = $this->app->make(TranslationService::class);

        $created = $service->create([
            'key' => 'old.key',
            'locale' => 'en',
            'content' => 'Old',
            'tags' => ['web'],
        ]);

        $updated = $service->update($created->id, [
            'key' => 'new.key',
            'locale' => 'fr',
            'content' => 'Nouveau',
            'tags' => [],
        ]);

        $this->assertSame('new.key', $updated->key);
        $this->assertSame('fr', $updated->locale->code);
        $this->assertSame('Nouveau', $updated->content);
        $this->assertCount(0, $updated->tags);
    }

    public function test_update_and_view_throw_when_missing(): void
    {
        $service = $this->app->make(TranslationService::class);

        $this->expectException(ModelNotFoundException::class);
        $service->view(999999);
    }

    public function test_update_missing_translation_throws(): void
    {
        $service = $this->app->make(TranslationService::class);

        $this->expectException(ModelNotFoundException::class);
        $service->update(999999, ['content' => 'x']);
    }

    public function test_create_without_tags_and_search_by_locale(): void
    {
        $this->postJson('/api/translations', [
            'key' => 'plain.key',
            'locale' => 'en',
            'content' => 'Plain',
        ])->assertCreated();

        $this->getJson('/api/translations?locale=en')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/translations?locale=fr')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_model_relations_are_available(): void
    {
        $locale = Locale::query()->where('code', 'en')->firstOrFail();
        $tag = Tag::query()->where('name', 'web')->firstOrFail();

        $translation = Translation::query()->create([
            'key' => 'rel.key',
            'locale_id' => $locale->id,
            'content' => 'Rel',
        ]);
        $translation->tags()->attach($tag->id);

        $this->assertTrue($locale->translations()->whereKey($translation->id)->exists());
        $this->assertTrue($tag->translations()->whereKey($translation->id)->exists());
    }

    public function test_api_returns_404_for_missing_translation(): void
    {
        $this->getJson('/api/translations/999999')->assertNotFound();
        $this->putJson('/api/translations/999999', ['content' => 'x'])->assertNotFound();
    }
}

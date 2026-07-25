<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Locale::query()->create(['code' => 'en', 'name' => 'English', 'is_active' => true]);
        Locale::query()->create(['code' => 'fr', 'name' => 'French', 'is_active' => true]);
        Tag::query()->create(['name' => 'web']);
        Tag::query()->create(['name' => 'mobile']);
    }

    private function authenticate(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_guest_cannot_access_translations(): void
    {
        $this->getJson('/api/translations')->assertUnauthorized();
    }

    public function test_can_create_view_and_update_translation(): void
    {
        $this->authenticate();

        $create = $this->postJson('/api/translations', [
            'key' => 'auth.login',
            'locale' => 'en',
            'content' => 'Login',
            'tags' => ['web', 'mobile'],
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.key', 'auth.login')
            ->assertJsonPath('data.content', 'Login');

        $this->assertEqualsCanonicalizing(['web', 'mobile'], $create->json('data.tags'));

        $id = $create->json('data.id');

        $this->getJson("/api/translations/{$id}")
            ->assertOk()
            ->assertJsonPath('data.key', 'auth.login');

        $update = $this->putJson("/api/translations/{$id}", [
            'content' => 'Sign in',
            'tags' => ['web'],
        ]);

        $update->assertOk()
            ->assertJsonPath('data.content', 'Sign in');

        $this->assertSame(['web'], $update->json('data.tags'));
    }

    public function test_can_search_by_key_content_and_tags(): void
    {
        $this->authenticate();

        $locale = Locale::query()->where('code', 'en')->firstOrFail();
        $web = Tag::query()->where('name', 'web')->firstOrFail();

        $translation = Translation::query()->create([
            'key' => 'home.title',
            'locale_id' => $locale->id,
            'content' => 'Welcome home',
        ]);
        $translation->tags()->attach($web->id);

        Translation::query()->create([
            'key' => 'home.subtitle',
            'locale_id' => $locale->id,
            'content' => 'Something else',
        ]);

        $this->getJson('/api/translations?key=home.title')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/translations?content=Welcome')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/translations?tags[]=web')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_export_returns_flat_json_map_for_frontend(): void
    {
        $this->authenticate();

        $locale = Locale::query()->where('code', 'en')->firstOrFail();

        Translation::query()->create([
            'key' => 'auth.login',
            'locale_id' => $locale->id,
            'content' => 'Login',
        ]);

        $response = $this->getJson('/api/export/en');

        $response->assertOk()
            ->assertJsonPath('locale', 'en')
            ->assertHeader('ETag');

        $this->assertSame('Login', $response->json('translations')['auth.login']);
    }

    public function test_export_always_returns_updated_translations_after_write(): void
    {
        $this->authenticate();

        $this->postJson('/api/translations', [
            'key' => 'auth.login',
            'locale' => 'en',
            'content' => 'Login',
            'tags' => ['web'],
        ])->assertCreated();

        $first = $this->getJson('/api/export/en');
        $first->assertOk();
        $this->assertSame('Login', $first->json('translations')['auth.login']);

        $id = Translation::query()->where('key', 'auth.login')->value('id');

        $this->putJson("/api/translations/{$id}", [
            'content' => 'Sign in now',
        ])->assertOk();

        $second = $this->getJson('/api/export/en');
        $second->assertOk();
        $this->assertSame('Sign in now', $second->json('translations')['auth.login']);
        $this->assertGreaterThan($first->json('version'), $second->json('version'));
    }
}

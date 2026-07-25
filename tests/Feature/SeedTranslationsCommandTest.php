<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_command_inserts_requested_rows(): void
    {
        $this->artisan('translations:seed', ['--count' => 25, '--chunk' => 10])
            ->assertSuccessful();

        $this->assertGreaterThanOrEqual(25, Translation::query()->count());
        $this->assertTrue(Locale::query()->where('code', 'en')->exists());
        $this->assertTrue(Tag::query()->where('name', 'web')->exists());
    }

    public function test_seed_command_fails_when_reference_data_missing(): void
    {
        $this->artisan('translations:seed', [
            '--count' => 1,
            '--skip-reference-seed' => true,
        ])->assertFailed();
    }
}

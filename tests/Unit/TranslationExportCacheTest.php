<?php

namespace Tests\Unit;

use App\Services\TranslationExportCache;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TranslationExportCacheTest extends TestCase
{
    public function test_invalidate_bumps_version_and_changes_cache_key(): void
    {
        Cache::flush();

        $cache = new TranslationExportCache;
        $before = $cache->key('en', ['web']);
        $versionBefore = $cache->currentVersion();

        $cache->invalidate();

        $this->assertSame($versionBefore + 1, $cache->currentVersion());
        $this->assertNotSame($before, $cache->key('en', ['web']));
    }
}

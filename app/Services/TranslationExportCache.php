<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Keeps JSON export responses fast while guaranteeing freshness.
 *
 * Every write bumps a global version. Cache keys include that version, so
 * after any create/update the next export request cannot hit a stale payload.
 */
class TranslationExportCache
{
    private const VERSION_KEY = 'translations.export_version';

    public function currentVersion(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 0);
    }

    public function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, $this->currentVersion() + 1);
    }

    /**
     * @param  array<int, string>|null  $tags
     */
    public function key(string $localeCode, ?array $tags = null): string
    {
        $normalizedTags = $tags ?? [];
        sort($normalizedTags);

        return sprintf(
            'translations.export.v%d.%s.%s',
            $this->currentVersion(),
            $localeCode,
            md5(implode(',', $normalizedTags))
        );
    }

    public function etag(string $localeCode, ?array $tags = null): string
    {
        return '"'.$this->key($localeCode, $tags).'"';
    }
}

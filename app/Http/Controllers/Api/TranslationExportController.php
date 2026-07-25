<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExportTranslationRequest;
use App\Services\TranslationExportCache;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/**
 * JSON export endpoint for frontend frameworks (e.g. Vue.js i18n).
 *
 * Guarantees: every request returns up-to-date translations. Create/update
 * operations bump an export version that is embedded in the cache key, so a
 * cached payload can never outlive the latest write.
 */
class TranslationExportController extends Controller
{
    public function __construct(
        private readonly TranslationService $translations,
        private readonly TranslationExportCache $exportCache,
    ) {}

    #[OA\Get(
        path: '/api/export/{locale}',
        summary: 'Export translations as a flat JSON map for frontend apps',
        description: 'Always returns the latest translations. Suitable for Vue i18n / similar loaders. Optional tags filter. CDN-friendly ETag headers are included when CDN support is enabled.',
        security: [['sanctum' => []]],
        tags: ['Export'],
        parameters: [
            new OA\Parameter(name: 'locale', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'en')),
            new OA\Parameter(
                name: 'tags',
                in: 'query',
                description: 'Comma-separated or array of tags',
                schema: new OA\Schema(type: 'string', example: 'web,mobile')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Flat key/value translation map',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'locale', type: 'string', example: 'en'),
                        new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'string')),
                        new OA\Property(property: 'version', type: 'integer', example: 3),
                        new OA\Property(property: 'generated_at', type: 'string', format: 'date-time'),
                        new OA\Property(
                            property: 'translations',
                            type: 'object',
                            example: ['auth.login' => 'Login', 'home.title' => 'Welcome'],
                            additionalProperties: new OA\AdditionalProperties(type: 'string')
                        ),
                    ]
                )
            ),
            new OA\Response(response: 304, description: 'Not Modified (ETag match)'),
            new OA\Response(response: 422, description: 'Invalid locale'),
        ]
    )]
    public function __invoke(ExportTranslationRequest $request, string $locale): JsonResponse
    {
        $tags = $request->validated('tags');
        $payload = $this->translations->export($locale, $tags);
        $etag = $this->exportCache->etag($locale, $tags);

        if ($request->headers->get('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag(trim($etag, '"'));
        }

        $response = response()
            ->json($payload)
            ->header('X-Translations-Version', (string) $payload['version']);

        if (config('translations.cdn.enabled')) {
            $response
                ->header('Cache-Control', (string) config('translations.cdn.cache_control'))
                ->header('ETag', $etag)
                ->header('CDN-Cache-Control', (string) config('translations.cdn.cache_control'));

            $cdnUrl = config('translations.cdn.url');
            if (! empty($cdnUrl)) {
                $response->header('X-CDN-URL', rtrim((string) $cdnUrl, '/').'/export/'.$locale);
            }
        } else {
            // Always fresh for clients / edge caches when CDN mode is off.
            $response->header('Cache-Control', 'no-cache, must-revalidate');
            $response->header('ETag', $etag);
        }

        return $response;
    }
}

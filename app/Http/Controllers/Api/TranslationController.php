<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchTranslationRequest;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationService $translations,
    ) {}

    #[OA\Post(
        path: '/api/translations',
        summary: 'Create a translation',
        security: [['sanctum' => []]],
        tags: ['Translations'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['key', 'locale', 'content'],
                properties: [
                    new OA\Property(property: 'key', type: 'string', example: 'auth.login'),
                    new OA\Property(property: 'locale', type: 'string', example: 'en'),
                    new OA\Property(property: 'content', type: 'string', example: 'Login'),
                    new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'string'), example: ['web', 'mobile']),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translations->create($request->validated());

        return (new TranslationResource($translation))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/translations/{translation}',
        summary: 'Update a translation',
        security: [['sanctum' => []]],
        tags: ['Translations'],
        parameters: [
            new OA\Parameter(name: 'translation', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Updated'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function update(UpdateTranslationRequest $request, int $translation): TranslationResource
    {
        return new TranslationResource(
            $this->translations->update($translation, $request->validated())
        );
    }

    #[OA\Get(
        path: '/api/translations/{translation}',
        summary: 'View a translation',
        security: [['sanctum' => []]],
        tags: ['Translations'],
        parameters: [
            new OA\Parameter(name: 'translation', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function show(int $translation): TranslationResource
    {
        return new TranslationResource($this->translations->view($translation));
    }

    #[OA\Get(
        path: '/api/translations',
        summary: 'Search translations by key, content, locale, or tags',
        security: [['sanctum' => []]],
        tags: ['Translations'],
        parameters: [
            new OA\Parameter(name: 'key', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'content', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'locale', in: 'query', schema: new OA\Schema(type: 'string', example: 'en')),
            new OA\Parameter(name: 'tags[]', in: 'query', schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string'))),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', example: 25)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
        ]
    )]
    public function index(SearchTranslationRequest $request): AnonymousResourceCollection
    {
        $filters = $request->safe()->only(['key', 'content', 'locale', 'tags']);
        $perPage = (int) ($request->validated('per_page') ?? 25);

        return TranslationResource::collection(
            $this->translations->search($filters, $perPage)
        );
    }
}

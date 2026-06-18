<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLanguageRequest;
use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\LanguageResource;
use App\Http\Resources\TagResource;
use App\Http\Resources\TranslationResource;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationService $translationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['locale', 'key', 'content', 'tags']);
        $perPage = min((int) $request->get('per_page', 15), 100);

        $results = $this->translationService->search($filters, $perPage);

        return TranslationResource::collection($results);
    }

    public function store(StoreTranslationRequest $request): JsonResponse
    {
        try {
            $translation = $this->translationService->create($request->validated());
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return (new TranslationResource($translation))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JsonResponse
    {
        $translation = $this->translationService->findById($id);

        if ($translation === null) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }

        return response()->json(new TranslationResource($translation));
    }

    public function update(UpdateTranslationRequest $request, int $id): JsonResponse
    {
        $translation = $this->translationService->findById($id);

        if ($translation === null) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }

        try {
            $updated = $this->translationService->update($translation, $request->validated());
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(new TranslationResource($updated));
    }

    public function destroy(int $id): JsonResponse
    {
        $translation = $this->translationService->findById($id);

        if ($translation === null) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }

        $this->translationService->delete($translation);

        return response()->json(['message' => 'Translation deleted successfully.']);
    }

    public function languages(): AnonymousResourceCollection
    {
        return LanguageResource::collection($this->translationService->listLanguages());
    }

    public function storeLanguage(StoreLanguageRequest $request): JsonResponse
    {
        $language = $this->translationService->createLanguage($request->validated());

        return (new LanguageResource($language))
            ->response()
            ->setStatusCode(201);
    }

    public function tags(): AnonymousResourceCollection
    {
        return TagResource::collection($this->translationService->listTags());
    }

    public function storeTag(StoreTagRequest $request): JsonResponse
    {
        $tag = $this->translationService->createTag($request->validated());

        return (new TagResource($tag))
            ->response()
            ->setStatusCode(201);
    }
}

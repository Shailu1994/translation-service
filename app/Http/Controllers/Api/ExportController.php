<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly TranslationService $translationService,
    ) {}

    public function __invoke(Request $request, string $locale): JsonResponse|Response
    {
        $tagSlugs = $request->filled('tags')
            ? array_filter(array_map('trim', explode(',', (string) $request->query('tags'))))
            : [];

        try {
            $export = $this->translationService->export($locale, $tagSlugs);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        $etag = '"'.$export['etag'].'"';

        if ($request->header('If-None-Match') === $etag) {
            return response()->noContent(304)
                ->header('ETag', $etag)
                ->header('Cache-Control', 'public, max-age=60, must-revalidate')
                ->header('X-Export-Version', (string) $export['version']);
        }

        return response()->json([
            'locale' => $locale,
            'tags' => $tagSlugs,
            'version' => $export['version'],
            'translations' => $export['data'],
        ])->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=60, must-revalidate')
            ->header('X-Export-Version', (string) $export['version']);
    }
}

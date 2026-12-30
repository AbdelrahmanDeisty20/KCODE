<?php

namespace App\Http\Controllers\API\Genral;

use App\Http\Controllers\Controller;
use App\Http\Resources\API\SkincareGuide\SkincareGuideArticleDetailsResource;
use App\Http\Resources\API\SkincareGuide\SkincareGuideArticleListResource;
use App\Http\Resources\API\SkincareGuide\SkincareGuideSettingResource;
use App\Services\SkincareGuideService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkincareGuideController extends Controller
{
    use ApiResponse;

    public function __construct(private SkincareGuideService $guideService) {}

    /**
     * Get Skincare Guide index configuration, sections, featured spotlight, and articles list.
     * GET /api/skincare-guide
     */
    public function index(Request $request): JsonResponse
    {
        $topic = $request->query('topic');
        $section = $request->query('section');

        $result = $this->guideService->getIndex(
            is_string($topic) ? $topic : null,
            is_string($section) ? $section : null
        );

        if (!$result['status']) {
            return $this->error($result['message'], 404);
        }

        $payload = $result['data'];
        $settings = $payload['settings'];
        $sections = $this->guideService->groupHomeSections($payload['all_articles']);
        $grouped = array_map(
            fn ($collection) => SkincareGuideArticleListResource::collection($collection),
            $sections
        );

        return $this->success([
            'guide'        => $settings ? new SkincareGuideSettingResource($settings) : null,
            'active_topic' => $payload['active_topic'],
            'featured'     => $payload['featured'] ? new SkincareGuideArticleListResource($payload['featured']) : null,
            'sections'     => $grouped,
            'articles'     => SkincareGuideArticleListResource::collection($payload['articles']),
        ], $result['message']);
    }

    /**
     * Search Skincare Guide articles with bilingual normalized keyword & priority scoring.
     * GET /api/skincare-guide/search
     */
    public function search(Request $request): JsonResponse
    {
        $q = (string) ($request->query('q') ?? $request->query('query') ?? '');
        $limit = (int) ($request->query('limit') ?? 2);
        $locale = $request->query('lang') ?: app()->getLocale();

        $result = $this->guideService->search($q, is_string($locale) ? $locale : null, $limit);
        $data = $result['data'];

        return $this->success([
            'query'   => $data['query'],
            'lang'    => $data['lang'],
            'count'   => $data['results']->count(),
            'results' => SkincareGuideArticleListResource::collection($data['results']),
        ], $result['message']);
    }

    /**
     * Get single Skincare Guide article by slug or guide_id with live product stock verification.
     * GET /api/skincare-guide/{slug}
     */
    public function show(string $slug): JsonResponse
    {
        $result = $this->guideService->getArticle($slug);

        if (!$result['status']) {
            return $this->error($result['message'], 404);
        }

        $data = $result['data'];

        return $this->success(
            new SkincareGuideArticleDetailsResource(
                $data['article'],
                $data['live_products'],
                $data['read_next'],
                $data['settings']
            ),
            $result['message']
        );
    }
}

<?php

namespace app\api\tag\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Tag;

class TagService extends BasicService
{
    public function showBySlug(string $slug): array
    {
        return $this->formatTag($this->requireBySlug($slug));
    }

    public function resourcesBySlug(string $slug, array $filters, int $page, int $pageSize): array
    {
        $tag = $this->requireBySlug($slug);
        $query = ApiPresenter::publishedResourceQuery()
            ->with(ApiPresenter::resourceCardWith())
            ->whereHas('tags', fn ($q) => $q->where('tags.id', (int)$tag->id));

        $query->orderByDesc('is_top');
        switch ((string)($filters['sort'] ?? 'latest')) {
            case 'oldest': $query->orderBy('published_at')->orderBy('id'); break;
            case 'featured': $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id'); break;
            case 'price_asc': $query->orderBy('price')->orderByDesc('id'); break;
            case 'price_desc': $query->orderByDesc('price')->orderByDesc('id'); break;
            default: $query->orderByDesc('published_at')->orderByDesc('id');
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        return [
            'tag' => $this->formatTag($tag),
            'items' => array_map(
                static fn ($resource) => ApiPresenter::resourceCard($resource),
                $result->items()
            ),
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
        ];
    }

    protected function requireBySlug(string $slug): Tag
    {
        $tag = Tag::query()->where('slug', trim($slug))->where('status', 1)->first();
        if (!$tag) throw new BusinessException('标签不存在', 40420);
        return $tag;
    }

    protected function formatTag(Tag $tag): array
    {
        return [
            'id' => (int)$tag->id,
            'name' => (string)$tag->name,
            'slug' => (string)$tag->slug,
            'color' => (string)($tag->color ?? ''),
            'description' => (string)($tag->description ?? ''),
            'resource_count' => (int)$tag->resource_count,
        ];
    }
}

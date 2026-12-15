<?php

namespace app\api\home\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\model\Banner;
use app\common\model\HomeSection;
use app\common\model\HomeSectionItem;
use app\common\model\Resource;

class HomeService extends BasicService
{
    /**
     * @return array{banners:list<array>,sections:list<array>}
     */
    public function index(string $position = 'home'): array
    {
        return [
            'banners' => $this->activeBanners($position),
            'sections' => $this->activeSections(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeBanners(string $position = 'home'): array
    {
        $now = date('Y-m-d H:i:s');
        $rows = Banner::query()
            ->with([
                'imageFile:id,url,path,original_name,file_type,extension',
                'mobileImageFile:id,url,path,original_name,file_type,extension',
                'targetCategory:id,name,slug',
                'targetResource:id,title,resource_no',
            ])
            ->where('status', 1)
            ->where('position', $position !== '' ? $position : 'home')
            ->where(function ($q) use ($now) {
                $q->whereNull('started_at')->orWhere('started_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $now);
            })
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->get();

        $out = [];
        foreach ($rows as $banner) {
            $out[] = [
                'id' => (int)$banner->id,
                'title' => (string)$banner->title,
                'subtitle' => (string)($banner->subtitle ?? ''),
                'position' => (string)$banner->position,
                'image' => ApiPresenter::fileStub($banner->imageFile),
                'mobile_image' => ApiPresenter::fileStub($banner->mobileImageFile),
                'target_type' => (string)$banner->target_type,
                'target_resource_id' => $banner->target_resource_id ? (int)$banner->target_resource_id : null,
                'target_category_id' => $banner->target_category_id ? (int)$banner->target_category_id : null,
                'target_resource' => $banner->targetResource ? [
                    'id' => (int)$banner->targetResource->id,
                    'title' => (string)$banner->targetResource->title,
                    'resource_no' => (string)($banner->targetResource->resource_no ?? ''),
                ] : null,
                'target_category' => $banner->targetCategory ? [
                    'id' => (int)$banner->targetCategory->id,
                    'name' => (string)$banner->targetCategory->name,
                    'slug' => (string)($banner->targetCategory->slug ?? ''),
                ] : null,
                'target_url' => (string)($banner->target_url ?? ''),
                'open_target' => (string)($banner->open_target ?? '_self'),
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeSections(): array
    {
        $sections = HomeSection::query()
            ->with([
                'items' => fn ($q) => $q->where('status', 1)->orderByDesc('sort')->orderBy('id'),
                'items.resource' => fn ($q) => $q->where('status', 2)
                    ->with(ApiPresenter::resourceCardWith()),
                'items.category:id,name,slug,content_type',
                'items.banner.imageFile:id,url,path,original_name,file_type,extension',
                'items.imageFile:id,url,path,original_name,file_type,extension',
                'category:id,name,slug',
            ])
            ->where('status', 1)
            ->orderByDesc('sort')
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($sections as $section) {
            $limit = max(1, (int)($section->item_limit ?: 12));
            $items = $this->resolveSectionItems($section, $limit);
            $out[] = [
                'id' => (int)$section->id,
                'code' => (string)$section->code,
                'title' => (string)$section->title,
                'subtitle' => (string)($section->subtitle ?? ''),
                'section_type' => (string)$section->section_type,
                'data_source' => (string)$section->data_source,
                'more_link' => (string)($section->more_link ?? ''),
                'config' => is_array($section->config) ? $section->config : null,
                'category' => $section->category ? [
                    'id' => (int)$section->category->id,
                    'name' => (string)$section->category->name,
                    'slug' => (string)$section->category->slug,
                ] : null,
                'items' => $items,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function resolveSectionItems(HomeSection $section, int $limit): array
    {
        $config = is_array($section->config) ? $section->config : [];
        $layout = (string)($config['layout'] ?? '');
        // 入口卡片不需要预取资源列表
        if ($layout === 'feature_card') {
            return [];
        }

        $source = (string)$section->data_source;
        if (in_array($source, ['latest', 'popular', 'sales', 'category'], true)) {
            return $this->autoResourceItems($section, $source === 'category' ? 'latest' : $source, $limit);
        }

        $items = [];
        foreach ($section->items ?? [] as $item) {
            /** @var HomeSectionItem $item */
            $formatted = $this->formatManualItem($item);
            if ($formatted === null) {
                continue;
            }
            $items[] = $formatted;
            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function autoResourceItems(HomeSection $section, string $source, int $limit): array
    {
        $query = ApiPresenter::publishedResourceQuery()
            ->with(ApiPresenter::resourceCardWith());

        if (!empty($section->category_id)) {
            $query->where('primary_category_id', (int)$section->category_id);
        }

        if ($source === 'popular') {
            // 无独立热度字段时用 is_featured + 发布时间近似
            $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id');
        } elseif ($source === 'sales') {
            $query->orderByDesc('is_top')->orderByDesc('published_at')->orderByDesc('id');
        } else {
            $query->orderByDesc('published_at')->orderByDesc('id');
        }

        $rows = $query->limit($limit)->get();
        $out = [];
        foreach ($rows as $resource) {
            $out[] = [
                'id' => 0,
                'item_type' => 'resource',
                'title' => (string)$resource->title,
                'description' => (string)($resource->summary ?? ''),
                'image' => null,
                'target_url' => '',
                'resource' => ApiPresenter::resourceCard($resource),
                'category' => null,
                'banner' => null,
            ];
        }

        return $out;
    }

    protected function formatManualItem(HomeSectionItem $item): ?array
    {
        $type = (string)$item->item_type;
        $resource = null;
        $category = null;
        $banner = null;

        if ($type === 'resource' || $type === 'article') {
            if (!$item->resource || (int)$item->resource->status !== 2) {
                return null;
            }
            $resource = ApiPresenter::resourceCard($item->resource);
        } elseif ($type === 'category') {
            if (!$item->category || (int)$item->category->status !== 1) {
                return null;
            }
            $category = [
                'id' => (int)$item->category->id,
                'name' => (string)$item->category->name,
                'slug' => (string)$item->category->slug,
                'content_type' => (string)$item->category->content_type,
            ];
        } elseif ($type === 'banner') {
            if (!$item->banner || (int)$item->banner->status !== 1) {
                return null;
            }
            $banner = [
                'id' => (int)$item->banner->id,
                'title' => (string)$item->banner->title,
                'image' => ApiPresenter::fileStub($item->banner->imageFile),
            ];
        }

        return [
            'id' => (int)$item->id,
            'item_type' => $type,
            'title' => (string)($item->title ?: ($resource['title'] ?? $category['name'] ?? $banner['title'] ?? '')),
            'description' => (string)($item->description ?? ''),
            'image' => ApiPresenter::fileStub($item->imageFile),
            'target_url' => (string)($item->target_url ?? ''),
            'resource' => $resource,
            'category' => $category,
            'banner' => $banner,
        ];
    }
}

<?php

namespace app\api\category\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Category;
use app\common\model\ResourceStatistic;

class CategoryService extends BasicService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function tree(): array
    {
        $rows = Category::query()
            ->with([
                'iconFile:id,url,path,original_name,file_type,extension',
                'coverFile:id,url,path,original_name,file_type,extension',
                'categoryDisplayConfig',
            ])
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $byParent = [];
        foreach ($rows as $row) {
            $pid = $row->parent_id === null ? 0 : (int)$row->parent_id;
            $byParent[$pid][] = $row;
        }

        return $this->buildTree($byParent, 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function showBySlug(string $slug): array
    {
        $slug = trim($slug);
        /** @var Category|null $category */
        $category = Category::query()
            ->with([
                'iconFile:id,url,path,original_name,file_type,extension',
                'coverFile:id,url,path,original_name,file_type,extension',
                'bannerFile:id,url,path,original_name,file_type,extension',
                'categoryDisplayConfig',
            ])
            ->where('slug', $slug)
            ->where('status', 1)
            ->first();

        if (!$category) {
            throw new BusinessException('分类不存在', 40401);
        }

        return $this->formatCategory($category, true);
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    public function resourcesBySlug(string $slug, array $filters, int $page, int $pageSize): array
    {
        $category = $this->requireBySlug($slug);
        $searchConfig = ApiPresenter::resolveCategoryDisplay($category)['search_config'] ?? [];
        if (array_key_exists('enabled', $searchConfig) && !$searchConfig['enabled']) {
            throw new BusinessException('该分类未启用搜索', 40321);
        }
        $categoryIds = !empty($searchConfig['include_children'])
            ? $this->categoryScopeIds((int)$category->id)
            : [(int)$category->id];
        $query = ApiPresenter::publishedResourceQuery()
            ->with(ApiPresenter::resourceCardWith())
            ->whereIn('primary_category_id', $categoryIds);

        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $fields = array_values(array_intersect(
                ['title', 'subtitle', 'summary', 'author', 'tags'],
                (array)($searchConfig['fields'] ?? ['title', 'summary'])
            ));
            if ($fields === []) $fields = ['title', 'summary'];
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(function ($q) use ($fields, $like, $keyword) {
                $first = true;
                foreach ($fields as $field) {
                    $boolean = $first ? 'where' : 'orWhere';
                    if (in_array($field, ['title', 'subtitle', 'summary'], true)) {
                        $q->{$boolean}(function ($textQuery) use ($field, $like, $keyword) {
                            $textQuery->where($field, 'like', $like)
                                // 兼容旧数据字段字符集/排序规则不一致造成的中文 LIKE 失效。
                                ->orWhereRaw("LOCATE(HEX(?), HEX(COALESCE(`{$field}`, ''))) > 0", [$keyword]);
                        });
                    } elseif ($field === 'author') {
                        $authorFilter = fn ($user) => $user->where('nickname', 'like', $like)
                            ->orWhere('username', 'like', $like);
                        $first ? $q->whereHas('user', $authorFilter) : $q->orWhereHas('user', $authorFilter);
                    } elseif ($field === 'tags') {
                        $tagFilter = fn ($tag) => $tag->where('name', 'like', $like);
                        $first ? $q->whereHas('tags', $tagFilter) : $q->orWhereHas('tags', $tagFilter);
                    }
                    $first = false;
                }
            });
        }

        $allowedSorts = array_values(array_intersect(
            ['latest', 'oldest', 'created', 'featured', 'popular', 'likes', 'favorites', 'comments', 'rating', 'price_asc', 'price_desc'],
            (array)($searchConfig['sorts'] ?? ['latest', 'featured'])
        ));
        if ($allowedSorts === []) $allowedSorts = ['latest'];
        $sort = (string)($filters['sort'] ?? ($searchConfig['default_sort'] ?? $allowedSorts[0]));
        if (!in_array($sort, $allowedSorts, true)) $sort = (string)($searchConfig['default_sort'] ?? $allowedSorts[0]);
        $this->applySort($query, $sort);

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $resource) {
            $items[] = ApiPresenter::resourceCard($resource);
        }

        return [
            'category' => $this->formatCategory($category, false),
            'items' => $items,
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
        ];
    }

    protected function requireBySlug(string $slug): Category
    {
        /** @var Category|null $category */
        $category = Category::query()
            ->with(['categoryDisplayConfig'])
            ->where('slug', trim($slug))
            ->where('status', 1)
            ->first();
        if (!$category) {
            throw new BusinessException('分类不存在', 40401);
        }

        return $category;
    }

    /** @return list<int> */
    protected function categoryScopeIds(int $rootId): array
    {
        $ids = [$rootId];
        $frontier = [$rootId];
        while ($frontier !== []) {
            $frontier = Category::query()->where('status', 1)->whereIn('parent_id', $frontier)
                ->pluck('id')->map(static fn ($id) => (int)$id)->all();
            $frontier = array_values(array_diff($frontier, $ids));
            $ids = array_merge($ids, $frontier);
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param array<int, list<Category>> $byParent
     * @return list<array<string, mixed>>
     */
    protected function buildTree(array $byParent, int $parentId): array
    {
        $out = [];
        foreach ($byParent[$parentId] ?? [] as $category) {
            $node = $this->formatCategory($category, false);
            $node['children'] = $this->buildTree($byParent, (int)$category->id);
            $out[] = $node;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatCategory(Category $category, bool $detail): array
    {
        $templates = ApiPresenter::resolveCategoryDisplay($category);
        $data = [
            'id' => (int)$category->id,
            'parent_id' => $category->parent_id !== null ? (int)$category->parent_id : null,
            'name' => (string)$category->name,
            'slug' => (string)$category->slug,
            'description' => (string)($category->description ?? ''),
            'content_type' => (string)$category->content_type,
            'theme_color' => (string)($category->theme_color ?? ''),
            'icon' => ApiPresenter::fileStub($category->relationLoaded('iconFile') ? $category->iconFile : null),
            'cover' => ApiPresenter::fileStub($category->relationLoaded('coverFile') ? $category->coverFile : null),
            'resource_count' => (int)$category->resource_count,
            'is_featured' => (int)$category->is_featured,
            'list_template' => $templates['list_template'],
            'detail_template' => $templates['detail_template'],
            'reader_mode' => $templates['reader_mode'],
            'content_mode' => $templates['content_mode'],
            'page_size' => $templates['page_size'],
            'load_mode' => $templates['load_mode'],
            'main_widgets' => $templates['main_widgets'],
            'sidebar_widgets' => $templates['sidebar_widgets'],
            'search_config' => $templates['search_config'] ?? [],
        ];

        if ($detail) {
            $data['banner'] = ApiPresenter::fileStub($category->relationLoaded('bannerFile') ? $category->bannerFile : null);
            $data['seo_title'] = (string)($category->seo_title ?? '');
            $data['seo_keywords'] = (string)($category->seo_keywords ?? '');
            $data['seo_description'] = (string)($category->seo_description ?? '');
        }

        return $data;
    }

    protected function applySort($query, string $sort): void
    {
        // Category pages always keep pinned resources above the selected sort.
        $query->orderByDesc('is_top');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('published_at')->orderBy('id');
                break;
            case 'price_asc':
                $query->orderBy('price')->orderByDesc('id');
                break;
            case 'price_desc':
                $query->orderByDesc('price')->orderByDesc('id');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id');
                break;
            case 'popular':
                $query->orderByDesc($this->statisticSort('download_count'))
                    ->orderByDesc($this->statisticSort('view_count'))->orderByDesc('id');
                break;
            case 'likes':
                $query->orderByDesc($this->statisticSort('like_count'))->orderByDesc('id');
                break;
            case 'favorites':
                $query->orderByDesc($this->statisticSort('favorite_count'))->orderByDesc('id');
                break;
            case 'comments':
                $query->orderByDesc($this->statisticSort('comment_count'))->orderByDesc('id');
                break;
            case 'rating':
                $query->orderByDesc($this->statisticSort('rating_average'))->orderByDesc('id');
                break;
            case 'created':
                $query->orderByDesc('created_at')->orderByDesc('id');
                break;
            default:
                $query->orderByDesc('published_at')->orderByDesc('id');
        }
    }

    protected function statisticSort(string $column)
    {
        return ResourceStatistic::query()
            ->select($column)
            ->whereColumn('resource_id', 'resources.id')
            ->limit(1);
    }
}

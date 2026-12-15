<?php

namespace app\admin\category\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Category;
use app\common\model\Template;

class CategoryService extends BasicService
{
    protected ?string $modelClass = Category::class;

    public const CONTENT_TYPES = ['marketplace', 'gallery', 'serial', 'article', 'forum'];

    /**
     * @return array{items:array,pagination:array}
     */
    public function listCategories(array $filters, int $page, int $pageSize): array
    {
        $query = Category::query()->with([
            'parent:id,name,slug',
            'categoryDisplayConfig:id,category_id,list_template_id,detail_template_id,reader_template_id,list_config,detail_config,load_mode,page_size',
        ]);
        $this->applyListFilters($query, $filters);

        $result = $query
            ->orderByRaw('`sort` asc, `id` asc')
            ->paginate($pageSize, ['*'], 'page', $page)
            ->toArray();

        $items = $this->appendTemplateCodesToItems($result['data'] ?? []);

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int)($result['current_page'] ?? $page),
                'page_size' => (int)($result['per_page'] ?? $pageSize),
                'total' => (int)($result['total'] ?? 0),
                'total_pages' => (int)($result['last_page'] ?? 0),
            ],
        ];
    }

    protected function applyListFilters($query, array $filters): void
    {
        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'like', $kw)->orWhere('slug', 'like', $kw);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        }
        if (isset($filters['content_type']) && $filters['content_type'] !== '') {
            $query->where('content_type', (string)$filters['content_type']);
        }
        if (array_key_exists('parent_id', $filters) && $filters['parent_id'] !== '' && $filters['parent_id'] !== null) {
            $parentId = (int)$filters['parent_id'];
            if ($parentId === 0) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
        }
        if (isset($filters['is_navigation']) && $filters['is_navigation'] !== '' && $filters['is_navigation'] !== null) {
            $query->where('is_navigation', (int)$filters['is_navigation']);
        }
        if (isset($filters['is_featured']) && $filters['is_featured'] !== '' && $filters['is_featured'] !== null) {
            $query->where('is_featured', (int)$filters['is_featured']);
        }

        $listTemplate = trim((string)($filters['list_template'] ?? ''));
        $detailTemplate = trim((string)($filters['detail_template'] ?? ''));
        $template = trim((string)($filters['template'] ?? ''));

        if ($listTemplate !== '') {
            $this->applyTemplateFilter($query, $listTemplate, ['list']);
        }
        if ($detailTemplate !== '') {
            $this->applyTemplateFilter($query, $detailTemplate, ['detail']);
        }
        if ($template !== '' && $listTemplate === '' && $detailTemplate === '') {
            $this->applyTemplateFilter($query, $template, ['list', 'detail', 'reader']);
        }
    }

    /**
     * 按模板 code / name / id 过滤分类（关联 display_configs）。
     *
     * @param list<string> $scopes list|detail|reader
     */
    protected function applyTemplateFilter($query, string $template, array $scopes): void
    {
        $template = trim($template);
        if ($template === '') {
            return;
        }

        $ids = [];
        if (ctype_digit($template)) {
            $ids[] = (int)$template;
        }

        $escaped = addcslashes($template, '%_\\');
        $matchedIds = Template::query()
            ->where(function ($q) use ($template, $escaped) {
                $q->where('code', $template)
                    ->orWhere('name', 'like', '%' . $escaped . '%');
            })
            ->pluck('id')
            ->map(fn ($id) => (int)$id)
            ->all();
        $ids = array_values(array_unique(array_merge($ids, $matchedIds)));

        $query->whereHas('categoryDisplayConfig', function ($dq) use ($ids, $template, $scopes) {
            $dq->where(function ($inner) use ($ids, $template, $scopes) {
                if (in_array('list', $scopes, true)) {
                    $inner->orWhere(function ($q) use ($ids, $template) {
                        if ($ids !== []) {
                            $q->whereIn('list_template_id', $ids);
                        }
                        $q->orWhere('list_config->list_template', $template);
                    });
                }
                if (in_array('detail', $scopes, true)) {
                    $inner->orWhere(function ($q) use ($ids, $template) {
                        if ($ids !== []) {
                            $q->whereIn('detail_template_id', $ids);
                        }
                        $q->orWhere('detail_config->detail_template', $template);
                    });
                }
                if (in_array('reader', $scopes, true)) {
                    $inner->orWhere(function ($q) use ($ids, $template) {
                        if ($ids !== []) {
                            $q->whereIn('reader_template_id', $ids);
                        }
                        $q->orWhere('reader_config->reader_template', $template);
                    });
                }
            });
        });
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    protected function appendTemplateCodesToItems(array $items): array
    {
        $needIds = [];
        foreach ($items as $item) {
            $config = $item['category_display_config'] ?? null;
            if (!is_array($config)) {
                continue;
            }
            foreach (['list_template_id', 'detail_template_id'] as $field) {
                if (!empty($config[$field])) {
                    $needIds[] = (int)$config[$field];
                }
            }
        }
        $needIds = array_values(array_unique($needIds));
        $codeMap = [];
        if ($needIds !== []) {
            $codeMap = Template::query()
                ->whereIn('id', $needIds)
                ->pluck('code', 'id')
                ->map(fn ($code) => (string)$code)
                ->all();
        }

        foreach ($items as &$item) {
            $config = $item['category_display_config'] ?? null;
            $listTemplate = '';
            $detailTemplate = '';
            $detailConfig = [];
            if (is_array($config)) {
                $listConfig = $config['list_config'] ?? [];
                $detailConfig = $config['detail_config'] ?? [];
                if (is_string($listConfig)) {
                    $listConfig = json_decode($listConfig, true) ?: [];
                }
                if (is_string($detailConfig)) {
                    $detailConfig = json_decode($detailConfig, true) ?: [];
                }
                if (!is_array($detailConfig)) {
                    $detailConfig = [];
                }
                $listTemplate = (string)($listConfig['list_template'] ?? '');
                $detailTemplate = (string)($detailConfig['detail_template'] ?? '');
                if ($listTemplate === '' && !empty($config['list_template_id'])) {
                    $listTemplate = (string)($codeMap[(int)$config['list_template_id']] ?? '');
                }
                if ($detailTemplate === '' && !empty($config['detail_template_id'])) {
                    $detailTemplate = (string)($codeMap[(int)$config['detail_template_id']] ?? '');
                }
            }
            $item['list_template'] = $this->normalizeListTemplate($listTemplate);
            $item['detail_template'] = $this->normalizeDetailTemplate(
                $detailTemplate !== '' ? $detailTemplate : (string)($item['content_type'] ?? '')
            );
            $item['reader_mode'] = $this->resolveReaderMode($item['detail_template'], $detailConfig, (string)($item['content_type'] ?? ''));
            $item['content_mode'] = $this->resolveContentMode($item['detail_template'], $detailConfig, $item['reader_mode']);
        }
        unset($item);

        return $items;
    }

    public function tree(?int $status = null): array
    {
        $query = Category::query()->orderByRaw('`sort` asc, `id` asc');
        if ($status !== null) {
            $query->where('status', $status);
        }

        $rows = $query->get([
            'id', 'parent_id', 'name', 'slug', 'content_type', 'status',
            'is_navigation', 'is_featured', 'sort', 'resource_count',
            'icon_file_id', 'cover_file_id', 'theme_color',
        ])->toArray();

        $configMap = $this->loadDisplayConfigMap(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $id = (int)$row['id'];
            $cfg = $configMap[$id] ?? null;
            $contentType = (string)($row['content_type'] ?? 'marketplace');
            $listTemplate = $this->normalizeListTemplate((string)($cfg['list_template'] ?? ''));
            $detailTemplate = $this->normalizeDetailTemplate(
                (string)(($cfg['detail_template'] ?? '') !== '' ? $cfg['detail_template'] : $contentType)
            );
            $row['list_template'] = $listTemplate !== '' ? $listTemplate : $this->defaultListTemplate($contentType);
            $row['detail_template'] = $detailTemplate !== '' ? $detailTemplate : $contentType;
            $row['reader_mode'] = $this->resolveReaderMode($row['detail_template'], $cfg['detail_config'] ?? [], $contentType);
            $row['content_mode'] = $this->resolveContentMode($row['detail_template'], $cfg['detail_config'] ?? [], $row['reader_mode']);
        }
        unset($row);

        return $this->buildTree($rows);
    }

    public function detail(int $id): array
    {
        /** @var Category|null $category */
        $category = Category::query()
            ->with([
                'parent:id,name,slug',
                'iconFile:id,url,path,disk',
                'coverFile:id,url,path,disk',
                'bannerFile:id,url,path,disk',
            ])
            ->find($id);

        if (!$category) {
            throw new BusinessException('分类不存在', 40401);
        }

        $data = $category->toArray();
        $data['children_count'] = Category::query()->where('parent_id', $id)->count();
        $data['page_config'] = $this->getPageConfig($id);

        return $data;
    }

    /**
     * 读取分类页配置（模板 / 加载方式 / 权限开关）
     */
    public function getPageConfig(int $categoryId): array
    {
        $this->assertCategoryExists($categoryId);

        /** @var \app\common\model\CategoryDisplayConfig|null $config */
        $config = \app\common\model\CategoryDisplayConfig::query()
            ->where('category_id', $categoryId)
            ->first();

        return $this->formatPageConfig($config);
    }

    /**
     * 保存分类页配置到 mo_category_display_configs
     */
    public function savePageConfig(int $categoryId, array $payload): array
    {
        $this->assertCategoryExists($categoryId);

        $listTemplate = $this->normalizeListTemplate(trim((string)($payload['list_template'] ?? '')));
        $detailTemplate = $this->normalizeDetailTemplate(trim((string)($payload['detail_template'] ?? '')));
        $readerMode = $this->normalizeReaderMode(trim((string)($payload['reader_mode'] ?? '')));
        $contentMode = $this->normalizeContentMode(trim((string)($payload['content_mode'] ?? '')));
        $loadMode = $this->normalizeLoadModeIn((string)($payload['load_mode'] ?? 'pagination'));
        $pageSize = max(5, min(100, (int)($payload['page_size'] ?? 20)));
        $showCount = (int)($payload['show_count'] ?? 1) ? 1 : 0;
        $allowSubmit = (int)($payload['allow_submit'] ?? 0) ? 1 : 0;
        $menuIcon = array_key_exists('menu_icon', $payload)
            ? trim((string)$payload['menu_icon'])
            : null;
        $searchConfig = null;
        if (array_key_exists('search_enabled', $payload)) {
            $allowedFields = ['title', 'subtitle', 'summary', 'author', 'tags'];
            $allowedSorts = ['latest', 'oldest', 'featured', 'price_asc', 'price_desc'];
            $fields = array_values(array_intersect($allowedFields, (array)($payload['search_fields'] ?? [])));
            $sorts = array_values(array_intersect($allowedSorts, (array)($payload['search_sorts'] ?? [])));
            if ($fields === []) $fields = ['title', 'summary'];
            if ($sorts === []) $sorts = ['latest', 'featured'];
            $defaultSort = (string)($payload['search_default_sort'] ?? 'latest');
            if (!in_array($defaultSort, $sorts, true)) $defaultSort = $sorts[0];
            $searchConfig = [
                'enabled' => (int)$payload['search_enabled'] === 1,
                'placeholder' => trim((string)($payload['search_placeholder'] ?? '')),
                'fields' => $fields,
                'sorts' => $sorts,
                'default_sort' => $defaultSort,
                'include_children' => (int)($payload['search_include_children'] ?? 0) === 1,
            ];
        }

        if (!in_array($loadMode, ['pagination', 'infinite', 'load_more'], true)) {
            throw new BusinessException('不支持的加载方式', 42238);
        }

        if ($detailTemplate === 'serial') {
            if ($readerMode === '') {
                $readerMode = 'novel';
            }
            if ($contentMode === '') {
                $contentMode = $readerMode === 'video' ? 'episodes' : 'chapters';
            }
        } else {
            $readerMode = '';
            $contentMode = '';
        }

        $listTemplateId = $listTemplate !== ''
            ? $this->resolveTemplateId($listTemplate, 'list')
            : null;
        $detailTemplateId = $detailTemplate !== ''
            ? $this->resolveTemplateId($detailTemplate, 'detail')
            : null;
        $readerTemplateId = $readerMode !== ''
            ? $this->resolveTemplateId($readerMode, 'reader')
            : null;

        /** @var \app\common\model\CategoryDisplayConfig|null $config */
        $config = \app\common\model\CategoryDisplayConfig::query()
            ->where('category_id', $categoryId)
            ->first();

        $listConfig = is_array($config?->list_config) ? $config->list_config : [];
        $detailConfig = is_array($config?->detail_config) ? $config->detail_config : [];
        $readerConfig = is_array($config?->reader_config) ? $config->reader_config : [];

        if ($listTemplate !== '') {
            $listConfig['list_template'] = $listTemplate;
        }
        $listConfig['show_count'] = $showCount;
        $listConfig['allow_submit'] = $allowSubmit;
        if ($menuIcon !== null) {
            $listConfig['menu_icon'] = $menuIcon;
        }
        if ($searchConfig !== null) {
            $listConfig['search'] = $searchConfig;
        }

        if ($detailTemplate !== '') {
            $detailConfig['detail_template'] = $detailTemplate;
        }
        if ($detailTemplate === 'serial') {
            $detailConfig['reader_mode'] = $readerMode;
            $detailConfig['content_mode'] = $contentMode;
            $readerConfig['reader_template'] = $readerMode;
        } else {
            unset($detailConfig['reader_mode'], $detailConfig['content_mode']);
            $readerConfig = [];
        }

        // 详情装修布局：仅在显式传入时覆盖，避免分类表单保存时清空
        $mainWidgets = $payload['main_widgets'] ?? $payload['mainWidgets'] ?? null;
        $sidebarWidgets = $payload['sidebar_widgets'] ?? $payload['sidebarWidgets'] ?? null;
        if (is_array($mainWidgets)) {
            $detailConfig['main_widgets'] = array_values($mainWidgets);
            $detailConfig['mainWidgets'] = $detailConfig['main_widgets'];
        }
        if (is_array($sidebarWidgets)) {
            $detailConfig['sidebar_widgets'] = array_values($sidebarWidgets);
            $detailConfig['sidebarWidgets'] = $detailConfig['sidebar_widgets'];
        }

        $row = [
            'category_id' => $categoryId,
            'list_template_id' => $listTemplateId,
            'detail_template_id' => $detailTemplateId,
            'reader_template_id' => $readerTemplateId,
            'load_mode' => $loadMode,
            'page_size' => $pageSize,
            'list_config' => $listConfig,
            'detail_config' => $detailConfig,
            'reader_config' => $readerConfig !== [] ? $readerConfig : null,
            'inherit_global_list' => 0,
            'inherit_global_detail' => 0,
            'inherit_global_reader' => $readerMode === '' ? 1 : 0,
        ];

        if ($config) {
            $config->fill($row);
            $config->save();
        } else {
            $row['default_sort_field'] = 'published_at';
            $row['default_sort_direction'] = 'desc';
            $config = \app\common\model\CategoryDisplayConfig::query()->create($row);
        }

        return $this->formatPageConfig($config->fresh());
    }

    protected function formatPageConfig(?\app\common\model\CategoryDisplayConfig $config): array
    {
        if (!$config) {
            return [
                'list_template' => '',
                'detail_template' => '',
                'reader_mode' => '',
                'content_mode' => '',
                'load_mode' => 'pagination',
                'page_size' => 20,
                'show_count' => 1,
                'allow_submit' => 0,
                'menu_icon' => '',
                'search' => [],
                'list_template_id' => null,
                'detail_template_id' => null,
                'reader_template_id' => null,
                'main_widgets' => [],
                'sidebar_widgets' => [],
                'detail_config' => [],
            ];
        }

        $listConfig = is_array($config->list_config) ? $config->list_config : [];
        $detailConfig = is_array($config->detail_config) ? $config->detail_config : [];
        $readerConfig = is_array($config->reader_config) ? $config->reader_config : [];

        $listTemplate = (string)($listConfig['list_template'] ?? '');
        $detailTemplate = (string)($detailConfig['detail_template'] ?? '');

        // 若 JSON 无 code，尝试用模板表回填
        if ($listTemplate === '' && $config->list_template_id) {
            $listTemplate = (string)(\app\common\model\Template::query()
                ->where('id', $config->list_template_id)->value('code') ?? '');
        }
        if ($detailTemplate === '' && $config->detail_template_id) {
            $detailTemplate = (string)(\app\common\model\Template::query()
                ->where('id', $config->detail_template_id)->value('code') ?? '');
        }

        $listTemplate = $this->normalizeListTemplate($listTemplate);
        $detailTemplate = $this->normalizeDetailTemplate($detailTemplate);
        $readerMode = $this->resolveReaderMode($detailTemplate, $detailConfig + $readerConfig, '');
        $contentMode = $this->resolveContentMode($detailTemplate, $detailConfig, $readerMode);

        $mainWidgets = $detailConfig['main_widgets'] ?? $detailConfig['mainWidgets'] ?? [];
        $sidebarWidgets = $detailConfig['sidebar_widgets'] ?? $detailConfig['sidebarWidgets'] ?? [];
        if (!is_array($mainWidgets)) {
            $mainWidgets = [];
        }
        if (!is_array($sidebarWidgets)) {
            $sidebarWidgets = [];
        }

        return [
            'list_template' => $listTemplate,
            'detail_template' => $detailTemplate,
            'reader_mode' => $readerMode,
            'content_mode' => $contentMode,
            'load_mode' => $this->normalizeLoadModeOut((string)$config->load_mode),
            'page_size' => (int)$config->page_size,
            'show_count' => (int)($listConfig['show_count'] ?? 1),
            'allow_submit' => (int)($listConfig['allow_submit'] ?? 0),
            'menu_icon' => (string)($listConfig['menu_icon'] ?? ''),
            'search' => is_array($listConfig['search'] ?? null) ? $listConfig['search'] : [],
            'list_template_id' => $config->list_template_id ? (int)$config->list_template_id : null,
            'detail_template_id' => $config->detail_template_id ? (int)$config->detail_template_id : null,
            'reader_template_id' => $config->reader_template_id ? (int)$config->reader_template_id : null,
            'main_widgets' => array_values($mainWidgets),
            'sidebar_widgets' => array_values($sidebarWidgets),
            'detail_config' => [
                'detail_template' => $detailTemplate,
                'reader_mode' => $readerMode,
                'content_mode' => $contentMode,
                'main_widgets' => array_values($mainWidgets),
                'sidebar_widgets' => array_values($sidebarWidgets),
                'mainModules' => $detailConfig['mainModules'] ?? $detailConfig['main_modules'] ?? [],
                'sidebarModules' => $detailConfig['sidebarModules'] ?? $detailConfig['sidebar_modules'] ?? $detailConfig['sidebar'] ?? [],
            ],
        ];
    }

    /**
     * @param list<int|string> $categoryIds
     * @return array<int, array{list_template:string,detail_template:string,detail_config:array}>
     */
    protected function loadDisplayConfigMap(array $categoryIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
        if ($ids === []) {
            return [];
        }

        $rows = \app\common\model\CategoryDisplayConfig::query()
            ->whereIn('category_id', $ids)
            ->get(['category_id', 'list_template_id', 'detail_template_id', 'reader_template_id', 'list_config', 'detail_config', 'reader_config'])
            ->all();

        $needIds = [];
        foreach ($rows as $row) {
            foreach (['list_template_id', 'detail_template_id', 'reader_template_id'] as $field) {
                if (!empty($row->{$field})) {
                    $needIds[] = (int)$row->{$field};
                }
            }
        }
        $codeMap = [];
        if ($needIds !== []) {
            $codeMap = Template::query()
                ->whereIn('id', array_values(array_unique($needIds)))
                ->pluck('code', 'id')
                ->map(fn ($code) => (string)$code)
                ->all();
        }

        $map = [];
        foreach ($rows as $row) {
            $listConfig = is_array($row->list_config) ? $row->list_config : [];
            $detailConfig = is_array($row->detail_config) ? $row->detail_config : [];
            $listTemplate = (string)($listConfig['list_template'] ?? '');
            $detailTemplate = (string)($detailConfig['detail_template'] ?? '');
            if ($listTemplate === '' && $row->list_template_id) {
                $listTemplate = (string)($codeMap[(int)$row->list_template_id] ?? '');
            }
            if ($detailTemplate === '' && $row->detail_template_id) {
                $detailTemplate = (string)($codeMap[(int)$row->detail_template_id] ?? '');
            }
            if (empty($detailConfig['reader_mode']) && $row->reader_template_id) {
                $detailConfig['reader_mode'] = (string)($codeMap[(int)$row->reader_template_id] ?? '');
            }
            $map[(int)$row->category_id] = [
                'list_template' => $listTemplate,
                'detail_template' => $detailTemplate,
                'detail_config' => $detailConfig,
            ];
        }

        return $map;
    }

    protected function normalizeListTemplate(string $code): string
    {
        $code = trim($code);
        return match ($code) {
            'resource-card' => 'marketplace',
            'cover-list' => 'media',
            'masonry' => 'gallery',
            'text-forum' => 'forum',
            default => $code,
        };
    }

    protected function normalizeDetailTemplate(string $code): string
    {
        $code = trim($code);
        return match ($code) {
            'standard', 'source' => 'marketplace',
            'reader' => 'serial',
            'forum' => 'article',
            default => $code,
        };
    }

    protected function normalizeReaderMode(string $code): string
    {
        $code = strtolower(trim($code));
        return in_array($code, ['novel', 'comic', 'video'], true) ? $code : '';
    }

    protected function normalizeContentMode(string $code): string
    {
        $code = strtolower(trim($code));
        return in_array($code, ['chapters', 'episodes'], true) ? $code : '';
    }

    /**
     * @param array<string, mixed> $detailConfig
     */
    protected function resolveReaderMode(string $detailTemplate, array $detailConfig, string $contentType): string
    {
        if ($detailTemplate !== 'serial' && $contentType !== 'serial') {
            return '';
        }
        $mode = $this->normalizeReaderMode((string)($detailConfig['reader_mode'] ?? $detailConfig['reader_template'] ?? ''));
        return $mode !== '' ? $mode : 'novel';
    }

    /**
     * @param array<string, mixed> $detailConfig
     */
    protected function resolveContentMode(string $detailTemplate, array $detailConfig, string $readerMode): string
    {
        if ($detailTemplate !== 'serial') {
            return '';
        }
        $mode = $this->normalizeContentMode((string)($detailConfig['content_mode'] ?? ''));
        if ($mode !== '') {
            return $mode;
        }
        return $readerMode === 'video' ? 'episodes' : 'chapters';
    }

    protected function defaultListTemplate(string $contentType): string
    {
        return match ($contentType) {
            'gallery' => 'gallery',
            'serial' => 'serial',
            'article' => 'media',
            'forum' => 'forum',
            default => 'marketplace',
        };
    }

    protected function resolveTemplateId(string $code, string $type): ?int
    {
        $id = \app\common\model\Template::query()
            ->where('code', $code)
            ->where('template_type', $type)
            ->where('status', 1)
            ->value('id');

        return $id ? (int)$id : null;
    }

    protected function normalizeLoadModeIn(string $mode): string
    {
        $mode = strtolower(trim($mode));
        return match ($mode) {
            'load-more', 'load_more' => 'load_more',
            'infinite' => 'infinite',
            default => 'pagination',
        };
    }

    protected function normalizeLoadModeOut(string $mode): string
    {
        return $mode === 'load_more' ? 'load-more' : $mode;
    }

    protected function assertCategoryExists(int $id): void
    {
        if (!Category::query()->where('id', $id)->exists()) {
            throw new BusinessException('分类不存在', 40401);
        }
    }

    public function createCategory(array $payload): array
    {
        $data = $this->normalizePayload($payload, true);
        $this->assertSlugUnique($data['slug']);
        $this->assertParentExists($data['parent_id'] ?? null);

        $data['resource_count'] = 0;
        $category = Category::query()->create($data);

        return $this->detail((int)$category->id);
    }

    public function updateCategory(int $id, array $payload): array
    {
        /** @var Category|null $category */
        $category = Category::query()->find($id);
        if (!$category) {
            throw new BusinessException('分类不存在', 40401);
        }

        $data = $this->normalizePayload($payload, false);
        if (isset($data['slug'])) {
            $this->assertSlugUnique($data['slug'], $id);
        }

        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $category->parent_id;
        if ($parentId !== null && (int)$parentId === $id) {
            throw new BusinessException('父分类不能是自己', 42231);
        }
        $this->assertParentExists($parentId);
        if ($parentId !== null) {
            $this->assertNotDescendant((int)$parentId, $id);
        }

        // 不允许直接改资源计数
        unset($data['resource_count']);

        $category->fill($data);
        $category->save();

        return $this->detail($id);
    }

    public function deleteCategory(int $id): void
    {
        /** @var Category|null $category */
        $category = Category::query()->find($id);
        if (!$category) {
            throw new BusinessException('分类不存在', 40401);
        }

        if (Category::query()->where('parent_id', $id)->exists()) {
            throw new BusinessException('请先删除或迁移子分类', 42232);
        }

        if ($category->resourceCategories()->exists() || $category->primaryCategoryResources()->exists()) {
            throw new BusinessException('分类下仍有关联资源，无法删除', 42233);
        }

        $category->delete();
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return list<array<string,mixed>>
     */
    protected function buildTree(array $rows, $parentId = null): array
    {
        $branch = [];
        foreach ($rows as $row) {
            $rowParent = $row['parent_id'] ?? null;
            $same = ($parentId === null && ($rowParent === null || $rowParent === ''))
                || ((int)$rowParent === (int)$parentId);

            if (!$same) {
                continue;
            }

            $children = $this->buildTree($rows, (int)$row['id']);
            $row['children'] = $children;
            $branch[] = $row;
        }

        return $branch;
    }

    protected function normalizePayload(array $payload, bool $creating): array
    {
        $data = [];

        if ($creating || array_key_exists('name', $payload)) {
            $name = trim((string)($payload['name'] ?? ''));
            if ($name === '') {
                throw new BusinessException('分类名称不能为空', 42230);
            }
            $data['name'] = mb_substr($name, 0, 100);
        }

        if ($creating || array_key_exists('slug', $payload)) {
            $slug = trim((string)($payload['slug'] ?? ''));
            if ($slug === '' && !empty($data['name'])) {
                $slug = $this->slugify($data['name']);
            }
            if ($slug === '' && isset($payload['name'])) {
                $slug = $this->slugify((string)$payload['name']);
            }
            if ($slug === '') {
                throw new BusinessException('分类标识不能为空', 42230);
            }
            $data['slug'] = mb_substr($slug, 0, 100);
        }

        if (array_key_exists('parent_id', $payload)) {
            $parentId = $payload['parent_id'];
            $data['parent_id'] = ($parentId === null || $parentId === '' || (int)$parentId === 0)
                ? null
                : (int)$parentId;
        } elseif ($creating) {
            $data['parent_id'] = null;
        }

        $stringDefaults = [
            'description' => '',
            'theme_color' => '',
            'seo_title' => '',
            'seo_keywords' => '',
            'seo_description' => '',
        ];
        foreach ($stringDefaults as $field => $default) {
            if ($creating || array_key_exists($field, $payload)) {
                $data[$field] = mb_substr(trim((string)($payload[$field] ?? $default)), 0, match ($field) {
                    'description', 'seo_description' => 1000,
                    'seo_keywords' => 500,
                    'seo_title' => 255,
                    default => 30,
                });
            }
        }

        if ($creating || array_key_exists('content_type', $payload)) {
            $type = (string)($payload['content_type'] ?? 'marketplace');
            if (!in_array($type, self::CONTENT_TYPES, true)) {
                throw new BusinessException('不支持的内容类型', 42234);
            }
            $data['content_type'] = $type;
        }

        foreach (['icon_file_id', 'cover_file_id', 'banner_file_id'] as $fileField) {
            if (array_key_exists($fileField, $payload)) {
                $val = $payload[$fileField];
                $data[$fileField] = ($val === null || $val === '' || (int)$val <= 0) ? null : (int)$val;
            } elseif ($creating) {
                $data[$fileField] = null;
            }
        }

        foreach (['status' => 1, 'is_navigation' => 1, 'is_featured' => 0, 'sort' => 0] as $field => $default) {
            if ($creating || array_key_exists($field, $payload)) {
                $data[$field] = (int)($payload[$field] ?? $default);
            }
        }

        return $data;
    }

    protected function assertSlugUnique(string $slug, ?int $ignoreId = null): void
    {
        $query = Category::withTrashed()->where('slug', $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        if ($query->exists()) {
            throw new BusinessException('分类标识已存在', 42235);
        }
    }

    protected function assertParentExists(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }
        if (!Category::query()->where('id', $parentId)->exists()) {
            throw new BusinessException('父分类不存在', 42236);
        }
    }

    protected function assertNotDescendant(int $parentId, int $categoryId): void
    {
        $current = Category::query()->find($parentId);
        $guard = 0;
        while ($current && $guard < 50) {
            if ((int)$current->id === $categoryId) {
                throw new BusinessException('不能将分类移动到自己的子分类下', 42237);
            }
            if (!$current->parent_id) {
                break;
            }
            $current = Category::query()->find((int)$current->parent_id);
            $guard++;
        }
    }

    protected function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9\p{Han}]+/u', '-', $text) ?? '';
        $text = trim($text, '-');
        if ($text === '') {
            $text = 'cat-' . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        return mb_substr($text, 0, 100);
    }
}

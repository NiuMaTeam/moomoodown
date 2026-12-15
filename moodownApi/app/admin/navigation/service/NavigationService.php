<?php

namespace app\admin\navigation\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Category;
use app\common\model\NavigationItem;
use app\common\model\Resource;
use support\Db;

class NavigationService extends BasicService
{
    protected ?string $modelClass = NavigationItem::class;

    public const LOCATIONS = ['header', 'footer'];
    public const TARGET_TYPES = ['home', 'resource', 'article', 'category', 'url', 'none'];
    public const OPEN_TARGETS = ['_self', '_blank'];
    public const PERMISSIONS = ['', 'guest', 'user', 'member', 'admin'];

    /**
     * @return array{location:string,items:list<array<string,mixed>>,locations:list<array{value:string,title:string}>}
     */
    public function tree(string $location): array
    {
        $location = $this->assertLocation($location);

        $rows = NavigationItem::query()
            ->with([
                'targetCategory:id,name,slug',
                'targetResource:id,title,slug,content_type',
                'iconFile:id,url,path,disk',
            ])
            ->where('location', $location)
            ->orderByRaw('`sort` asc, `id` asc')
            ->get();

        $formatted = $rows->map(fn (NavigationItem $item) => $this->format($item))->all();

        return [
            'location' => $location,
            'items' => $this->buildTree($formatted),
            'locations' => $this->locationOptions(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $payload = $this->normalize($data, true);
        /** @var NavigationItem $item */
        $item = NavigationItem::query()->create($payload);

        return $this->detail((int)$item->id);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        $item = $this->requireItem($id);
        $payload = $this->normalize($data, false, $item);
        $item->fill($payload)->save();

        return $this->detail($id);
    }

    public function destroy(int $id): void
    {
        $item = $this->requireItem($id);
        $ids = $this->collectDescendantIds($item->location, [(int)$item->id]);
        NavigationItem::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param array{location:string,items:list<array{id:int,parent_id?:int|null,sort?:int}>} $payload
     * @return array{location:string,items:list<array<string,mixed>>,locations:list<array{value:string,title:string}>}
     */
    public function reorder(array $payload): array
    {
        $location = $this->assertLocation((string)($payload['location'] ?? ''));
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        if ($items === []) {
            throw new BusinessException('排序数据不能为空', 42250);
        }

        $ids = [];
        foreach ($items as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
                throw new BusinessException('排序项 ID 无效', 42250);
            }
            $ids[] = $id;
        }
        $ids = array_values(array_unique($ids));

        $existing = NavigationItem::query()
            ->where('location', $location)
            ->whereIn('id', $ids)
            ->get(['id', 'location'])
            ->keyBy('id');

        if ($existing->count() !== count($ids)) {
            throw new BusinessException('存在不属于当前菜单位置的菜单项', 42250);
        }

        $parentMap = [];
        foreach ($items as $index => $row) {
            $id = (int)$row['id'];
            $parentId = array_key_exists('parent_id', $row) && $row['parent_id'] !== null && $row['parent_id'] !== ''
                ? (int)$row['parent_id']
                : null;
            if ($parentId === 0) {
                $parentId = null;
            }
            if ($parentId === $id) {
                throw new BusinessException('菜单不能成为自己的父级', 42250);
            }
            if ($parentId !== null && !$existing->has($parentId) && !in_array($parentId, $ids, true)) {
                // parent must be in same location payload or already same location
                $parent = NavigationItem::query()->find($parentId);
                if (!$parent || $parent->location !== $location) {
                    throw new BusinessException('父级菜单无效或不在同一位置', 42250);
                }
            }
            $parentMap[$id] = $parentId;
        }

        foreach ($parentMap as $id => $parentId) {
            $cursor = $parentId;
            $guard = 0;
            while ($cursor !== null) {
                if ($cursor === $id) {
                    throw new BusinessException('菜单层级存在循环引用', 42250);
                }
                $cursor = $parentMap[$cursor] ?? null;
                if ($cursor === null) {
                    break;
                }
                if (++$guard > 50) {
                    throw new BusinessException('菜单层级过深', 42250);
                }
            }
        }

        Db::transaction(function () use ($items, $parentMap) {
            foreach ($items as $index => $row) {
                $id = (int)$row['id'];
                $sort = array_key_exists('sort', $row) ? (int)$row['sort'] : $index;
                NavigationItem::query()->where('id', $id)->update([
                    'parent_id' => $parentMap[$id],
                    'sort' => max(0, $sort),
                ]);
            }
        });

        return $this->tree($location);
    }

    /**
     * 从导航分类批量创建菜单项
     *
     * @param list<int> $categoryIds
     * @return array{location:string,items:list<array<string,mixed>>,locations:list<array{value:string,title:string}>,created:int}
     */
    public function createFromCategories(string $location, array $categoryIds, ?int $parentId = null): array
    {
        $location = $this->assertLocation($location);
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
        if ($categoryIds === []) {
            throw new BusinessException('请选择要添加的分类', 42250);
        }

        if ($parentId) {
            $parent = $this->requireItem($parentId);
            if ($parent->location !== $location) {
                throw new BusinessException('父级菜单位置不匹配', 42250);
            }
        }

        $categories = Category::query()
            ->whereIn('id', $categoryIds)
            ->where('status', 1)
            ->orderByRaw('`sort` asc, `id` asc')
            ->get(['id', 'name', 'slug']);

        if ($categories->isEmpty()) {
            throw new BusinessException('未找到可用分类', 40441);
        }

        $maxSort = (int)NavigationItem::query()
            ->where('location', $location)
            ->where(function ($q) use ($parentId) {
                if ($parentId) {
                    $q->where('parent_id', $parentId);
                } else {
                    $q->whereNull('parent_id');
                }
            })
            ->max('sort');

        $created = 0;
        Db::transaction(function () use ($categories, $location, $parentId, &$maxSort, &$created) {
            foreach ($categories as $category) {
                $maxSort++;
                NavigationItem::query()->create([
                    'parent_id' => $parentId,
                    'location' => $location,
                    'title' => (string)$category->name,
                    'icon_file_id' => null,
                    'icon_name' => '',
                    'target_type' => 'category',
                    'target_resource_id' => null,
                    'target_category_id' => (int)$category->id,
                    'target_url' => '',
                    'open_target' => '_self',
                    'permission' => '',
                    'status' => 1,
                    'sort' => $maxSort,
                ]);
                $created++;
            }
        });

        $tree = $this->tree($location);
        $tree['created'] = $created;

        return $tree;
    }

    /**
     * 将源位置菜单树复制到目标位置（可覆盖）
     *
     * @return array{location:string,items:list<array<string,mixed>>,locations:list<array{value:string,title:string}>,copied:int}
     */
    public function copyFrom(string $targetLocation, string $sourceLocation = 'header', bool $replace = true): array
    {
        $targetLocation = $this->assertLocation($targetLocation);
        $sourceLocation = $this->assertLocation($sourceLocation);

        if ($targetLocation === $sourceLocation) {
            throw new BusinessException('不能复制到相同位置', 42250);
        }

        $sourceItems = NavigationItem::query()
            ->where('location', $sourceLocation)
            ->orderByRaw('`sort` asc, `id` asc')
            ->get()
            ->all();

        if ($sourceItems === []) {
            throw new BusinessException('源菜单位置暂无菜单可复制', 42250);
        }

        $copied = 0;
        Db::transaction(function () use ($sourceItems, $targetLocation, $replace, &$copied) {
            if ($replace) {
                NavigationItem::query()->where('location', $targetLocation)->delete();
            }

            /** @var array<int, int> $idMap oldId => newId */
            $idMap = [];

            // 先按层级：父级必须先创建。多轮扫描直到全部创建完
            $pending = $sourceItems;
            $guard = 0;
            while ($pending !== [] && $guard < 100) {
                $guard++;
                $nextPending = [];
                foreach ($pending as $item) {
                    $oldParentId = $item->parent_id ? (int)$item->parent_id : null;
                    if ($oldParentId !== null && !isset($idMap[$oldParentId])) {
                        $nextPending[] = $item;
                        continue;
                    }

                    $new = NavigationItem::query()->create([
                        'parent_id' => $oldParentId !== null ? $idMap[$oldParentId] : null,
                        'location' => $targetLocation,
                        'title' => (string)$item->title,
                        'icon_file_id' => $item->icon_file_id,
                        'icon_name' => (string)($item->icon_name ?? ''),
                        'icon_color' => (string)($item->icon_color ?? ''),
                        'badge_text' => (string)($item->badge_text ?? ''),
                        'badge_color' => (string)($item->badge_color ?? ''),
                        'badge_text_color' => (string)($item->badge_text_color ?? ''),
                        'text_effect' => (string)($item->text_effect ?? 'default'),
                        'text_color' => (string)($item->text_color ?? ''),
                        'text_gradient_color' => (string)($item->text_gradient_color ?? ''),
                        'badge_effect' => (string)($item->badge_effect ?? 'solid'),
                        'badge_gradient_color' => (string)($item->badge_gradient_color ?? ''),
                        'target_type' => (string)$item->target_type,
                        'target_resource_id' => $item->target_resource_id,
                        'target_category_id' => $item->target_category_id,
                        'target_url' => (string)($item->target_url ?? ''),
                        'open_target' => (string)($item->open_target ?: '_self'),
                        'permission' => (string)($item->permission ?? ''),
                        'status' => (int)$item->status,
                        'sort' => (int)$item->sort,
                    ]);
                    $idMap[(int)$item->id] = (int)$new->id;
                    $copied++;
                }
                if (count($nextPending) === count($pending)) {
                    throw new BusinessException('源菜单存在无效父子关系，无法复制', 42250);
                }
                $pending = $nextPending;
            }
        });

        $tree = $this->tree($targetLocation);
        $tree['copied'] = $copied;

        return $tree;
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(int $id): array
    {
        $item = NavigationItem::query()
            ->with([
                'targetCategory:id,name,slug',
                'targetResource:id,title,slug,content_type',
                'iconFile:id,url,path,disk',
            ])
            ->find($id);

        if (!$item) {
            throw new BusinessException('菜单项不存在', 40450);
        }

        return $this->format($item);
    }

    /**
     * @return list<array{value:string,title:string}>
     */
    public function locationOptions(): array
    {
        return [
            ['value' => 'header', 'title' => '主导航'],
            ['value' => 'footer', 'title' => '页脚导航'],
        ];
    }

    protected function assertLocation(string $location): string
    {
        $location = trim($location);
        if (!in_array($location, self::LOCATIONS, true)) {
            throw new BusinessException('菜单位置无效', 42250);
        }

        return $location;
    }

    protected function requireItem(int $id): NavigationItem
    {
        /** @var NavigationItem|null $item */
        $item = NavigationItem::query()->find($id);
        if (!$item) {
            throw new BusinessException('菜单项不存在', 40450);
        }

        return $item;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function normalize(array $data, bool $creating, ?NavigationItem $existing = null): array
    {
        $location = $this->assertLocation((string)($data['location'] ?? $existing?->location ?? 'header'));

        $title = trim((string)($data['title'] ?? ($creating ? '' : (string)$existing->title)));
        if ($title === '') {
            throw new BusinessException('菜单名称不能为空', 42250);
        }

        $targetType = trim((string)($data['target_type'] ?? ($creating ? 'none' : (string)$existing->target_type)));
        if (!in_array($targetType, self::TARGET_TYPES, true)) {
            throw new BusinessException('跳转类型无效', 42250);
        }

        $parentId = null;
        if (array_key_exists('parent_id', $data)) {
            $parentId = ($data['parent_id'] === null || $data['parent_id'] === '' || (int)$data['parent_id'] === 0)
                ? null
                : (int)$data['parent_id'];
        } elseif (!$creating) {
            $parentId = $existing->parent_id ? (int)$existing->parent_id : null;
        }

        if ($parentId) {
            if ($existing && $parentId === (int)$existing->id) {
                throw new BusinessException('菜单不能成为自己的父级', 42250);
            }
            $parent = $this->requireItem($parentId);
            if ($parent->location !== $location) {
                throw new BusinessException('父级菜单必须在同一位置', 42250);
            }
            if ($existing) {
                $descendants = $this->collectDescendantIds($location, [(int)$existing->id]);
                if (in_array($parentId, $descendants, true)) {
                    throw new BusinessException('不能将菜单移动到其子级下', 42250);
                }
            }
        }

        $targetResourceId = null;
        $targetCategoryId = null;
        $targetUrl = trim((string)($data['target_url'] ?? ($creating ? '' : (string)($existing->target_url ?? ''))));

        if ($targetType === 'category') {
            $targetCategoryId = (int)($data['target_category_id'] ?? 0);
            if ($targetCategoryId <= 0) {
                throw new BusinessException('请选择目标分类', 42250);
            }
            if (!Category::query()->where('id', $targetCategoryId)->exists()) {
                throw new BusinessException('目标分类不存在', 40441);
            }
            $targetUrl = '';
        } elseif (in_array($targetType, ['resource', 'article'], true)) {
            $targetResourceId = (int)($data['target_resource_id'] ?? 0);
            if ($targetResourceId <= 0) {
                throw new BusinessException('请选择目标资源', 42250);
            }
            if (!Resource::query()->where('id', $targetResourceId)->exists()) {
                throw new BusinessException('目标资源不存在', 40442);
            }
            $targetUrl = '';
        } elseif ($targetType === 'url') {
            if ($targetUrl === '') {
                throw new BusinessException('请填写跳转链接', 42250);
            }
        } elseif ($targetType === 'home') {
            $targetUrl = $targetUrl !== '' ? $targetUrl : '/';
        } else {
            $targetUrl = '';
        }

        $openTarget = trim((string)($data['open_target'] ?? ($creating ? '_self' : (string)$existing->open_target)));
        if (!in_array($openTarget, self::OPEN_TARGETS, true)) {
            $openTarget = '_self';
        }

        $permission = trim((string)($data['permission'] ?? ($creating ? '' : (string)($existing->permission ?? ''))));
        if (!in_array($permission, self::PERMISSIONS, true)) {
            throw new BusinessException('显示权限无效', 42250);
        }

        $status = array_key_exists('status', $data)
            ? ((int)$data['status'] ? 1 : 0)
            : ($creating ? 1 : (int)$existing->status);

        $sort = array_key_exists('sort', $data)
            ? max(0, (int)$data['sort'])
            : ($creating
                ? ((int)NavigationItem::query()
                    ->where('location', $location)
                    ->where(function ($q) use ($parentId) {
                        if ($parentId) {
                            $q->where('parent_id', $parentId);
                        } else {
                            $q->whereNull('parent_id');
                        }
                    })
                    ->max('sort') + 1)
                : (int)$existing->sort);

        $iconFileId = array_key_exists('icon_file_id', $data)
            ? (!empty($data['icon_file_id']) ? (int)$data['icon_file_id'] : null)
            : ($creating ? null : $existing->icon_file_id);

        $iconName = array_key_exists('icon_name', $data)
            ? trim((string)$data['icon_name'])
            : ($creating ? '' : (string)($existing->icon_name ?? ''));

        $iconColor = $this->normalizeColor($data['icon_color'] ?? ($creating ? '' : $existing->icon_color));
        $badgeText = trim((string)($data['badge_text'] ?? ($creating ? '' : $existing->badge_text)));
        $badgeColor = $this->normalizeColor($data['badge_color'] ?? ($creating ? '#ff5b70' : $existing->badge_color), '#ff5b70');
        $badgeTextColor = $this->normalizeColor($data['badge_text_color'] ?? ($creating ? '#ffffff' : $existing->badge_text_color), '#ffffff');
        $textEffect = in_array(($data['text_effect'] ?? $existing?->text_effect ?? 'default'), ['default', 'gradient', 'shine'], true) ? (string)($data['text_effect'] ?? $existing?->text_effect ?? 'default') : 'default';
        $textColor = $this->normalizeColor($data['text_color'] ?? ($creating ? '' : $existing->text_color));
        $textGradientColor = $this->normalizeColor($data['text_gradient_color'] ?? ($creating ? '#8b5cf6' : $existing->text_gradient_color), '#8b5cf6');
        $badgeEffect = in_array(($data['badge_effect'] ?? $existing?->badge_effect ?? 'solid'), ['solid', 'gradient', 'shine'], true) ? (string)($data['badge_effect'] ?? $existing?->badge_effect ?? 'solid') : 'solid';
        $badgeGradientColor = $this->normalizeColor($data['badge_gradient_color'] ?? ($creating ? '#ff9f43' : $existing->badge_gradient_color), '#ff9f43');

        return [
            'parent_id' => $parentId,
            'location' => $location,
            'title' => mb_substr($title, 0, 100),
            'icon_file_id' => $iconFileId,
            'icon_name' => mb_substr($iconName, 0, 100),
            'icon_color' => $iconColor,
            'badge_text' => mb_substr($badgeText, 0, 12),
            'badge_color' => $badgeColor,
            'badge_text_color' => $badgeTextColor,
            'text_effect' => $textEffect,
            'text_color' => $textColor,
            'text_gradient_color' => $textGradientColor,
            'badge_effect' => $badgeEffect,
            'badge_gradient_color' => $badgeGradientColor,
            'target_type' => $targetType,
            'target_resource_id' => $targetResourceId,
            'target_category_id' => $targetCategoryId,
            'target_url' => mb_substr($targetUrl, 0, 500),
            'open_target' => $openTarget,
            'permission' => $permission,
            'status' => $status,
            'sort' => $sort,
        ];
    }

    /**
     * @param list<int> $rootIds
     * @return list<int>
     */
    protected function collectDescendantIds(string $location, array $rootIds): array
    {
        $all = NavigationItem::query()
            ->where('location', $location)
            ->get(['id', 'parent_id'])
            ->all();

        $childrenMap = [];
        foreach ($all as $row) {
            $pid = $row->parent_id ? (int)$row->parent_id : 0;
            $childrenMap[$pid][] = (int)$row->id;
        }

        $result = [];
        $stack = $rootIds;
        while ($stack) {
            $id = array_pop($stack);
            if (in_array($id, $result, true)) {
                continue;
            }
            $result[] = $id;
            foreach ($childrenMap[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return $result;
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
            $same = ($parentId === null && ($rowParent === null || $rowParent === '' || (int)$rowParent === 0))
                || ((int)$rowParent === (int)$parentId);

            if (!$same) {
                continue;
            }

            $row['children'] = $this->buildTree($rows, (int)$row['id']);
            $branch[] = $row;
        }

        return $branch;
    }

    /**
     * @return array<string, mixed>
     */
    public function format(NavigationItem $item): array
    {
        $category = $item->relationLoaded('targetCategory') ? $item->targetCategory : null;
        $resource = $item->relationLoaded('targetResource') ? $item->targetResource : null;
        $iconFile = $item->relationLoaded('iconFile') ? $item->iconFile : null;

        return [
            'id' => (int)$item->id,
            'parent_id' => $item->parent_id ? (int)$item->parent_id : null,
            'location' => (string)$item->location,
            'title' => (string)$item->title,
            'icon_file_id' => $item->icon_file_id ? (int)$item->icon_file_id : null,
            'icon_name' => (string)($item->icon_name ?? ''),
            'icon_color' => (string)($item->icon_color ?? ''),
            'badge_text' => (string)($item->badge_text ?? ''),
            'badge_color' => (string)($item->badge_color ?? '#ff5b70'),
            'badge_text_color' => (string)($item->badge_text_color ?? '#ffffff'),
            'text_effect' => (string)($item->text_effect ?? 'default'),
            'text_color' => (string)($item->text_color ?? ''),
            'text_gradient_color' => (string)($item->text_gradient_color ?? '#8b5cf6'),
            'badge_effect' => (string)($item->badge_effect ?? 'solid'),
            'badge_gradient_color' => (string)($item->badge_gradient_color ?? '#ff9f43'),
            'icon_file' => $iconFile ? [
                'id' => (int)$iconFile->id,
                'url' => (string)$iconFile->url,
            ] : null,
            'target_type' => (string)$item->target_type,
            'target_resource_id' => $item->target_resource_id ? (int)$item->target_resource_id : null,
            'target_category_id' => $item->target_category_id ? (int)$item->target_category_id : null,
            'target_url' => (string)($item->target_url ?? ''),
            'open_target' => (string)($item->open_target ?: '_self'),
            'permission' => (string)($item->permission ?? ''),
            'status' => (int)$item->status,
            'sort' => (int)$item->sort,
            'target_category' => $category ? [
                'id' => (int)$category->id,
                'name' => (string)$category->name,
                'slug' => (string)$category->slug,
            ] : null,
            'target_resource' => $resource ? [
                'id' => (int)$resource->id,
                'title' => (string)$resource->title,
                'slug' => (string)$resource->slug,
                'content_type' => (string)$resource->content_type,
            ] : null,
            'created_at' => (string)$item->created_at,
            'updated_at' => (string)$item->updated_at,
        ];
    }

    protected function normalizeColor(mixed $value, string $fallback = ''): string
    {
        $color = trim((string)$value);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $fallback;
    }
}

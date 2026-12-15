<?php

namespace app\admin\homeSection\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\model\HomeSection;
use app\common\model\HomeSectionItem;
use support\Db;

class HomeSectionService extends BasicService
{
    /**
     * @return list<array>
     */
    public function listSections(?int $status = null): array
    {
        $query = HomeSection::query()
            ->with(['category:id,name,slug'])
            ->withCount('items')
            ->orderByDesc('sort')
            ->orderByDesc('id');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get()->map(fn (HomeSection $row) => $this->format($row))->values()->all();
    }

    public function detail(int $id): array
    {
        /** @var HomeSection|null $section */
        $section = HomeSection::query()
            ->with([
                'category:id,name,slug',
                'items' => fn ($q) => $q->orderByDesc('sort')->orderBy('id'),
                'items.resource:id,title,resource_no',
                'items.category:id,name,slug',
                'items.banner:id,title',
                'items.imageFile:id,url,path',
            ])
            ->find($id);
        if (!$section) {
            throw new BusinessException('首页板块不存在', 40480);
        }
        return $this->format($section, true);
    }

    public function create(array $data): array
    {
        $payload = $this->normalize($data);
        if (HomeSection::query()->where('code', $payload['code'])->exists()) {
            throw new BusinessException('板块代码已存在', 42201);
        }
        $section = HomeSection::query()->create($payload);
        return $this->detail((int)$section->id);
    }

    public function update(int $id, array $data): array
    {
        /** @var HomeSection|null $section */
        $section = HomeSection::query()->find($id);
        if (!$section) {
            throw new BusinessException('首页板块不存在', 40480);
        }
        $payload = $this->normalize($data, $section);
        if ($payload['code'] !== $section->code
            && HomeSection::query()->where('code', $payload['code'])->where('id', '<>', $id)->exists()
        ) {
            throw new BusinessException('板块代码已存在', 42201);
        }
        $section->fill($payload);
        $section->save();
        return $this->detail($id);
    }

    public function updateStatus(int $id, int $status): array
    {
        /** @var HomeSection|null $section */
        $section = HomeSection::query()->find($id);
        if (!$section) {
            throw new BusinessException('首页板块不存在', 40480);
        }
        $section->status = $status ? 1 : 0;
        $section->save();
        return $this->detail($id);
    }

    public function destroy(int $id): void
    {
        /** @var HomeSection|null $section */
        $section = HomeSection::query()->find($id);
        if (!$section) {
            throw new BusinessException('首页板块不存在', 40480);
        }
        Db::transaction(function () use ($section) {
            HomeSectionItem::query()->where('section_id', $section->id)->delete();
            $section->delete();
        });
    }

    /**
     * @param list<array> $items
     */
    public function saveItems(int $sectionId, array $items): array
    {
        /** @var HomeSection|null $section */
        $section = HomeSection::query()->find($sectionId);
        if (!$section) {
            throw new BusinessException('首页板块不存在', 40480);
        }

        Db::transaction(function () use ($section, $items) {
            HomeSectionItem::query()->where('section_id', $section->id)->delete();
            foreach ($items as $index => $row) {
                $type = (string)($row['item_type'] ?? 'resource');
                HomeSectionItem::query()->create([
                    'section_id' => $section->id,
                    'item_type' => $type,
                    'resource_id' => in_array($type, ['resource', 'article'], true)
                        ? ((int)($row['resource_id'] ?? 0) ?: null) : null,
                    'category_id' => $type === 'category'
                        ? ((int)($row['category_id'] ?? 0) ?: null) : null,
                    'banner_id' => $type === 'banner'
                        ? ((int)($row['banner_id'] ?? 0) ?: null) : null,
                    'title' => trim((string)($row['title'] ?? '')),
                    'description' => trim((string)($row['description'] ?? '')),
                    'image_file_id' => !empty($row['image_file_id']) ? (int)$row['image_file_id'] : null,
                    'target_url' => trim((string)($row['target_url'] ?? '')),
                    'extra_data' => $row['extra_data'] ?? null,
                    'status' => isset($row['status']) ? ((int)$row['status'] ? 1 : 0) : 1,
                    'sort' => (int)($row['sort'] ?? (count($items) - $index)),
                ]);
            }
        });

        return $this->detail($sectionId);
    }

    /**
     * @param list<array{id:int,sort?:int}> $items
     */
    public function reorder(array $items): void
    {
        Db::transaction(function () use ($items) {
            foreach ($items as $index => $row) {
                $id = (int)($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                HomeSection::query()->where('id', $id)->update([
                    'sort' => (int)($row['sort'] ?? (count($items) - $index)),
                ]);
            }
        });
    }

    protected function normalize(array $data, ?HomeSection $existing = null): array
    {
        $code = trim((string)($data['code'] ?? $existing?->code ?? ''));
        $title = trim((string)($data['title'] ?? $existing?->title ?? ''));
        if ($code === '' || $title === '') {
            throw new BusinessException('请填写板块代码和标题', 42201);
        }
        if (!preg_match('/^[a-z][a-z0-9_\-]{1,39}$/', $code)) {
            throw new BusinessException('板块代码须为小写字母开头的标识', 42201);
        }

        $dataSource = (string)($data['data_source'] ?? $existing?->data_source ?? 'latest');
        $categoryId = array_key_exists('category_id', $data)
            ? ($data['category_id'] ? (int)$data['category_id'] : null)
            : ($existing?->category_id);

        $config = $data['config'] ?? $existing?->config;
        if (!is_array($config)) {
            $config = [];
        }
        if (array_key_exists('image_file_id', $data)) {
            $imageId = $data['image_file_id'] ? (int)$data['image_file_id'] : null;
            if ($imageId) {
                $config['image_file_id'] = $imageId;
            } else {
                unset($config['image_file_id']);
            }
        }
        if (array_key_exists('color', $data) && $data['color'] !== null && $data['color'] !== '') {
            $config['color'] = (string)$data['color'];
        }

        return [
            'code' => $code,
            'title' => $title,
            'subtitle' => trim((string)($data['subtitle'] ?? $existing?->subtitle ?? '')),
            'section_type' => (string)($data['section_type'] ?? $existing?->section_type ?? 'resources'),
            'data_source' => $dataSource,
            'category_id' => $dataSource === 'category' ? $categoryId : ($categoryId ?: null),
            'item_limit' => max(1, (int)($data['item_limit'] ?? $existing?->item_limit ?? 12)),
            'more_link' => trim((string)($data['more_link'] ?? $existing?->more_link ?? '')),
            'config' => $config ?: null,
            'status' => isset($data['status']) ? ((int)$data['status'] ? 1 : 0) : (int)($existing?->status ?? 1),
            'sort' => (int)($data['sort'] ?? $existing?->sort ?? 0),
        ];
    }

    protected function format(HomeSection $section, bool $detail = false): array
    {
        $config = is_array($section->config) ? $section->config : [];
        $imageFileId = !empty($config['image_file_id']) ? (int)$config['image_file_id'] : null;
        $image = null;
        if ($imageFileId) {
            $file = File::query()->find($imageFileId);
            if ($file) {
                $image = [
                    'id' => (int)$file->id,
                    'url' => (string)($file->url ?? ''),
                    'path' => (string)($file->path ?? ''),
                ];
            }
        }

        $data = [
            'id' => (int)$section->id,
            'code' => (string)$section->code,
            'title' => (string)$section->title,
            'subtitle' => (string)($section->subtitle ?? ''),
            'section_type' => (string)$section->section_type,
            'data_source' => (string)$section->data_source,
            'category_id' => $section->category_id ? (int)$section->category_id : null,
            'category' => $section->category ? [
                'id' => (int)$section->category->id,
                'name' => (string)$section->category->name,
                'slug' => (string)($section->category->slug ?? ''),
            ] : null,
            'item_limit' => (int)$section->item_limit,
            'more_link' => (string)($section->more_link ?? ''),
            'color' => (string)($config['color'] ?? ''),
            'image_file_id' => $imageFileId,
            'image' => $image,
            'image_url' => $image['url'] ?? null,
            'config' => $config,
            'status' => (int)$section->status,
            'sort' => (int)$section->sort,
            'items_count' => (int)($section->items_count ?? ($section->relationLoaded('items') ? $section->items->count() : 0)),
            'created_at' => $this->formatTime($section->created_at),
            'updated_at' => $this->formatTime($section->updated_at),
        ];

        if ($detail && $section->relationLoaded('items')) {
            $data['items'] = $section->items->map(function (HomeSectionItem $item) {
                return [
                    'id' => (int)$item->id,
                    'item_type' => (string)$item->item_type,
                    'resource_id' => $item->resource_id ? (int)$item->resource_id : null,
                    'resource' => $item->resource ? [
                        'id' => (int)$item->resource->id,
                        'title' => (string)$item->resource->title,
                    ] : null,
                    'category_id' => $item->category_id ? (int)$item->category_id : null,
                    'category' => $item->category ? [
                        'id' => (int)$item->category->id,
                        'name' => (string)$item->category->name,
                    ] : null,
                    'banner_id' => $item->banner_id ? (int)$item->banner_id : null,
                    'banner' => $item->banner ? [
                        'id' => (int)$item->banner->id,
                        'title' => (string)$item->banner->title,
                    ] : null,
                    'title' => (string)($item->title ?? ''),
                    'description' => (string)($item->description ?? ''),
                    'image_file_id' => $item->image_file_id ? (int)$item->image_file_id : null,
                    'image_url' => $item->imageFile?->url,
                    'target_url' => (string)($item->target_url ?? ''),
                    'extra_data' => $item->extra_data,
                    'status' => (int)$item->status,
                    'sort' => (int)$item->sort,
                ];
            })->values()->all();
        }

        return $data;
    }

    protected function formatTime($value): ?string
    {
        if (!$value) {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        return $value->format('Y-m-d H:i:s');
    }
}

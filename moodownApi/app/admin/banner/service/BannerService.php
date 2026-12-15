<?php

namespace app\admin\banner\service;

use app\admin\auth\support\AdminAuth;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Banner;
use app\common\model\File;

class BannerService extends BasicService
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listBanners(array $filters, int $page, int $pageSize): array
    {
        $query = Banner::query()
            ->with([
                'imageFile:id,url,path,disk,original_name,file_name,file_type,mime_type,extension',
                'mobileImageFile:id,url,path,disk,original_name,file_name,file_type,mime_type,extension',
            ])
            ->orderByDesc('sort')
            ->orderByDesc('id');

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        }
        if (!empty($filters['position'])) {
            $query->where('position', (string)$filters['position']);
        }
        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', $kw)->orWhere('subtitle', 'like', $kw);
            });
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            $items[] = $this->format($row);
        }

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
        ];
    }

    public function detail(int $id): array
    {
        /** @var Banner|null $banner */
        $banner = Banner::query()
            ->with([
                'imageFile:id,url,path,disk,original_name,file_name,file_type,mime_type,extension',
                'mobileImageFile:id,url,path,disk,original_name,file_name,file_type,mime_type,extension',
                'targetCategory:id,name,slug',
                'targetResource:id,title,resource_no',
            ])
            ->find($id);
        if (!$banner) {
            throw new BusinessException('Banner 不存在', 40470);
        }
        return $this->format($banner, true);
    }

    public function create(array $data): array
    {
        $payload = $this->normalize($data);
        $payload['created_by'] = AdminAuth::id();
        $payload['created_by_user_id'] = AdminAuth::userId();
        $banner = Banner::query()->create($payload);
        return $this->detail((int)$banner->id);
    }

    public function update(int $id, array $data): array
    {
        /** @var Banner|null $banner */
        $banner = Banner::query()->find($id);
        if (!$banner) {
            throw new BusinessException('Banner 不存在', 40470);
        }
        $banner->fill($this->normalize($data, $banner));
        $banner->save();
        return $this->detail($id);
    }

    public function updateStatus(int $id, int $status): array
    {
        /** @var Banner|null $banner */
        $banner = Banner::query()->find($id);
        if (!$banner) {
            throw new BusinessException('Banner 不存在', 40470);
        }
        $banner->status = $status ? 1 : 0;
        $banner->save();
        return $this->detail($id);
    }

    public function destroy(int $id): void
    {
        /** @var Banner|null $banner */
        $banner = Banner::query()->find($id);
        if (!$banner) {
            throw new BusinessException('Banner 不存在', 40470);
        }
        $banner->delete();
    }

    protected function normalize(array $data, ?Banner $existing = null): array
    {
        $imageId = isset($data['image_file_id']) ? (int)$data['image_file_id'] : ($existing?->image_file_id);
        if (!$imageId) {
            throw new BusinessException('请上传 Banner 图片', 42201);
        }
        if (!File::query()->where('id', $imageId)->exists()) {
            throw new BusinessException('Banner 图片不存在', 40471);
        }

        $mobileId = array_key_exists('mobile_image_file_id', $data)
            ? ($data['mobile_image_file_id'] ? (int)$data['mobile_image_file_id'] : null)
            : ($existing?->mobile_image_file_id);
        if ($mobileId && !File::query()->where('id', $mobileId)->exists()) {
            throw new BusinessException('移动端图片不存在', 40471);
        }

        $targetType = (string)($data['target_type'] ?? $existing?->target_type ?? 'none');
        $payload = [
            'title' => trim((string)($data['title'] ?? $existing?->title ?? '')),
            'subtitle' => trim((string)($data['subtitle'] ?? $existing?->subtitle ?? '')),
            'image_file_id' => $imageId,
            'mobile_image_file_id' => $mobileId,
            'position' => (string)($data['position'] ?? $existing?->position ?? 'home'),
            'position_value' => trim((string)($data['position_value'] ?? $existing?->position_value ?? '')),
            'target_type' => $targetType,
            'target_resource_id' => null,
            'target_category_id' => null,
            // 数据库历史结构将 target_url 定义为 NOT NULL；无跳转时使用空字符串。
            'target_url' => '',
            'open_target' => (string)($data['open_target'] ?? $existing?->open_target ?? '_self'),
            'status' => isset($data['status']) ? ((int)$data['status'] ? 1 : 0) : (int)($existing?->status ?? 1),
            'sort' => (int)($data['sort'] ?? $existing?->sort ?? 0),
            'started_at' => $data['started_at'] ?? $existing?->started_at,
            'ended_at' => $data['ended_at'] ?? $existing?->ended_at,
        ];

        if ($payload['title'] === '') {
            throw new BusinessException('请填写标题', 42201);
        }

        if ($targetType === 'resource' || $targetType === 'article') {
            $rid = (int)($data['target_resource_id'] ?? 0);
            if ($rid <= 0) {
                throw new BusinessException('请选择目标资源', 42201);
            }
            $payload['target_resource_id'] = $rid;
        } elseif ($targetType === 'category') {
            $cid = (int)($data['target_category_id'] ?? 0);
            if ($cid <= 0) {
                throw new BusinessException('请选择目标分类', 42201);
            }
            $payload['target_category_id'] = $cid;
        } elseif ($targetType === 'external_url') {
            $url = trim((string)($data['target_url'] ?? ''));
            if ($url === '') {
                throw new BusinessException('请填写跳转链接', 42201);
            }
            $payload['target_url'] = $url;
        }

        return $payload;
    }

    protected function format(Banner $banner, bool $detail = false): array
    {
        $image = $this->fileStub($banner->imageFile);
        $mobile = $this->fileStub($banner->mobileImageFile);
        $data = [
            'id' => (int)$banner->id,
            'title' => (string)$banner->title,
            'subtitle' => (string)($banner->subtitle ?? ''),
            'image_file_id' => $banner->image_file_id ? (int)$banner->image_file_id : null,
            'image' => $image,
            'image_url' => $image['url'] ?? null,
            'mobile_image_file_id' => $banner->mobile_image_file_id ? (int)$banner->mobile_image_file_id : null,
            'mobile_image' => $mobile,
            'position' => (string)$banner->position,
            'position_value' => (string)($banner->position_value ?? ''),
            'target_type' => (string)$banner->target_type,
            'target_resource_id' => $banner->target_resource_id ? (int)$banner->target_resource_id : null,
            'target_category_id' => $banner->target_category_id ? (int)$banner->target_category_id : null,
            'target_url' => (string)($banner->target_url ?? ''),
            'open_target' => (string)($banner->open_target ?? '_self'),
            'status' => (int)$banner->status,
            'sort' => (int)$banner->sort,
            'started_at' => $this->formatTime($banner->started_at),
            'ended_at' => $this->formatTime($banner->ended_at),
            'created_at' => $this->formatTime($banner->created_at),
        ];

        if ($detail) {
            $data['target_resource'] = $banner->targetResource ? [
                'id' => (int)$banner->targetResource->id,
                'title' => (string)$banner->targetResource->title,
                'resource_no' => (string)($banner->targetResource->resource_no ?? ''),
            ] : null;
            $data['target_category'] = $banner->targetCategory ? [
                'id' => (int)$banner->targetCategory->id,
                'name' => (string)$banner->targetCategory->name,
                'slug' => (string)($banner->targetCategory->slug ?? ''),
            ] : null;
        }

        return $data;
    }

    protected function fileStub($file): ?array
    {
        if (!$file) {
            return null;
        }
        return [
            'id' => (int)$file->id,
            'url' => (string)($file->url ?? ''),
            'path' => (string)($file->path ?? ''),
            'original_name' => (string)($file->original_name ?? ''),
            'file_name' => (string)($file->file_name ?? ''),
            'file_type' => (string)($file->file_type ?? ''),
            'mime_type' => (string)($file->mime_type ?? ''),
            'extension' => (string)($file->extension ?? ''),
        ];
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

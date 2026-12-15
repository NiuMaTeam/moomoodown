<?php

namespace app\admin\file\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\service\FileService as CommonFileService;
use Webman\Http\UploadFile;

class FileService extends BasicService
{
    protected ?string $modelClass = File::class;

    public function __construct(
        protected CommonFileService $fileService = new CommonFileService()
    ) {
    }

    /**
     * @return array{items:array,pagination:array}
     */
    public function listFiles(array $filters, int $page, int $pageSize): array
    {
        $query = File::query()->orderByDesc('id');

        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('original_name', 'like', $kw)
                    ->orWhere('file_name', 'like', $kw)
                    ->orWhere('file_no', 'like', $kw)
                    ->orWhere('path', 'like', $kw);
            });
        }

        if (!empty($filters['file_type'])) {
            $query->where('file_type', (string)$filters['file_type']);
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $status = (int)$filters['status'];
            // 删除会写 status=2 + SoftDeletes，筛「失效」时需含已软删记录
            if ($status === 2) {
                $query->withTrashed()->where(function ($q) {
                    $q->where('status', 2)->orWhereNotNull('deleted_at');
                });
            } else {
                $query->where('status', $status);
            }
        }

        if (!empty($filters['disk'])) {
            $query->where('disk', (string)$filters['disk']);
        }

        if (!empty($filters['extension'])) {
            $query->where('extension', strtolower((string)$filters['extension']));
        }

        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }

        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page)->toArray();
        $items = array_map(fn (array $row) => $this->format($row), $result['data'] ?? []);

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

    public function detail(int $id): array
    {
        /** @var File|null $file */
        $file = File::query()->find($id);
        if (!$file) {
            throw new BusinessException('文件不存在', 40420);
        }

        return $this->format($file->toArray());
    }

    public function upload(UploadFile $file, ?string $subdir = null, ?int $adminId = null, ?string $disk = null): array
    {
        $record = $this->fileService->uploadAndStore($file, [
            'admin_id' => $adminId,
            'subdir' => $subdir,
            'disk' => $disk,
            'visibility' => $disk === 'baidu_pan' ? 'private' : 'public',
        ]);

        return $this->format($record->toArray());
    }

    public function destroy(int $id): void
    {
        /** @var File|null $file */
        $file = File::query()->find($id);
        if (!$file) {
            throw new BusinessException('文件不存在', 40420);
        }

        // 软删除；对象存储物理删除后续按需接入
        $file->status = 2;
        $file->save();
        $file->delete();
    }

    /**
     * 签发临时下载地址（目前支持百度网盘）
     */
    public function downloadUrl(int $id): array
    {
        /** @var File|null $file */
        $file = File::query()->find($id);
        if (!$file) {
            throw new BusinessException('文件不存在', 40420);
        }

        if ((string)$file->disk === CommonFileService::DISK_BAIDU_PAN) {
            return [
                'id' => (int)$file->id,
                'disk' => (string)$file->disk,
                'url' => $this->fileService->getBaiduDownloadUrl($file),
            ];
        }

        if ((string)$file->url !== '') {
            return [
                'id' => (int)$file->id,
                'disk' => (string)$file->disk,
                'url' => (string)$file->url,
            ];
        }

        throw new BusinessException('该文件没有可用下载地址', 40421);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    protected function format(array $row): array
    {
        $size = (int)($row['file_size'] ?? 0);
        $metadata = is_array($row['metadata'] ?? null) ? $row['metadata'] : null;
        $archive = is_array($metadata['archive'] ?? null) ? $metadata['archive'] : null;
        $directoryTree = is_array($archive['tree'] ?? null) ? $archive['tree'] : [];
        $archiveSummary = null;
        if ($archive) {
            $archiveSummary = [
                'parse_status' => (string)($archive['parse_status'] ?? ''),
                'parse_error' => $archive['parse_error'] ?? null,
                'file_count' => (int)($archive['file_count'] ?? 0),
                'dir_count' => (int)($archive['dir_count'] ?? 0),
                'total_size' => (int)($archive['total_size'] ?? 0),
                'max_depth' => (int)($archive['max_depth'] ?? 0),
            ];
        }

        return [
            'id' => (int)($row['id'] ?? 0),
            'file_no' => (string)($row['file_no'] ?? ''),
            'disk' => (string)($row['disk'] ?? ''),
            'file_type' => (string)($row['file_type'] ?? 'other'),
            'original_name' => (string)($row['original_name'] ?? ''),
            'file_name' => (string)($row['file_name'] ?? ''),
            'extension' => (string)($row['extension'] ?? ''),
            'mime_type' => (string)($row['mime_type'] ?? ''),
            'path' => (string)($row['path'] ?? ''),
            'url' => (string)($row['url'] ?? ''),
            'file_size' => $size,
            'file_size_text' => $this->formatSize($size),
            'width' => isset($row['width']) ? (int)$row['width'] : null,
            'height' => isset($row['height']) ? (int)$row['height'] : null,
            'visibility' => (string)($row['visibility'] ?? 'public'),
            'status' => (int)($row['status'] ?? 0),
            'reference_count' => (int)($row['reference_count'] ?? 0),
            'admin_id' => isset($row['admin_id']) ? (int)$row['admin_id'] : null,
            'user_id' => isset($row['user_id']) ? (int)$row['user_id'] : null,
            'metadata' => $metadata,
            'archive' => $archiveSummary,
            'directory_tree' => $directoryTree,
            'created_at' => $this->formatTime($row['created_at'] ?? null),
            'updated_at' => $this->formatTime($row['updated_at'] ?? null),
        ];
    }

    protected function formatTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        $ts = strtotime((string)$value);

        return $ts ? date('Y-m-d H:i:s', $ts) : (string)$value;
    }

    protected function formatSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 2) . ' MB';
        }

        return round($bytes / 1073741824, 2) . ' GB';
    }
}

<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\File;
use Webman\Http\UploadFile;

class FileService
{
    public const DISK_QINIU = 'qiniu';
    public const DISK_BAIDU_PAN = 'baidu_pan';

    /** @var list<string> */
    protected const ARCHIVE_EXT = ['zip', 'rar', '7z', 'tar', 'gz', 'iso', 'apk', 'exe', 'dmg', 'pkg', 'deb', 'rpm', 'msi', 'bin'];

    public function __construct(
        protected QiniuUploadService $qiniu = new QiniuUploadService(),
        protected BaiduPanUploadService $baiduPan = new BaiduPanUploadService(),
        protected ArchiveDirectoryParser $archiveParser = new ArchiveDirectoryParser()
    ) {
    }

    /**
     * 服务端接收表单文件 → 按磁盘分流上传 → 写入 files
     *
     * @param array{user_id?:?int,admin_id?:?int,subdir?:?string,visibility?:string,disk?:?string} $context
     */
    public function uploadAndStore(UploadFile $file, array $context = []): File
    {
        $disk = $this->resolveDisk($file, $context['disk'] ?? null);
        $ext = strtolower((string)($file->getUploadExtension() ?: 'bin'));
        $archiveMeta = $this->parseArchiveIfNeeded($file->getPathname(), $ext);
        $stagedPath = null;

        // Serial source files must survive the request. The split queue reads this
        // local copy only after the resource has been published successfully.
        if (($context['subdir'] ?? '') === 'serial-source') {
            $stageDir = runtime_path() . '/staging/serial';
            if (!is_dir($stageDir) && !mkdir($stageDir, 0775, true) && !is_dir($stageDir)) {
                throw new BusinessException('无法创建章节源文件暂存目录', 50073);
            }
            $stagedPath = $stageDir . '/' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!copy($file->getPathname(), $stagedPath)) {
                throw new BusinessException('章节源文件本地暂存失败', 50074);
            }
        }

        if ($disk === self::DISK_BAIDU_PAN) {
            try {
                $uploaded = $this->baiduPan->uploadUploadedFile($file, $context['subdir'] ?? null);
            } catch (\Throwable $e) {
                if ($stagedPath && is_file($stagedPath)) {
                    @unlink($stagedPath);
                }
                throw $e;
            }
            $metadata = is_array($uploaded['metadata'] ?? null) ? $uploaded['metadata'] : [];
            if ($archiveMeta !== null) {
                $metadata['archive'] = $archiveMeta;
            }
            if ($stagedPath !== null) {
                $metadata['staging'] = [
                    'local_path' => $stagedPath,
                    'status' => 'ready',
                    'split_status' => 'waiting_publish',
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }

            return $this->createFileRecord([
                'user_id' => $context['user_id'] ?? null,
                'admin_id' => $context['admin_id'] ?? null,
                'disk' => self::DISK_BAIDU_PAN,
                'original_name' => $uploaded['original_name'],
                'extension' => $uploaded['extension'],
                'mime_type' => $uploaded['mime_type'],
                'path' => $uploaded['path'],
                'url' => $uploaded['url'],
                'file_size' => $uploaded['file_size'],
                'file_hash' => $uploaded['hash'],
                'hash_type' => 'content_md5',
                'width' => null,
                'height' => null,
                'visibility' => $context['visibility'] ?? 'private',
                'status' => 1,
                'metadata' => $metadata,
            ]);
        }

        $uploaded = $this->qiniu->uploadUploadedFile($file, $context['subdir'] ?? null);
        $metadata = [
            'bucket' => (string)config('qiniu.bucket'),
        ];
        if ($archiveMeta !== null) {
            $metadata['archive'] = $archiveMeta;
        }

        return $this->createFileRecord([
            'user_id' => $context['user_id'] ?? null,
            'admin_id' => $context['admin_id'] ?? null,
            'disk' => self::DISK_QINIU,
            'original_name' => $uploaded['original_name'],
            'extension' => $uploaded['extension'],
            'mime_type' => $uploaded['mime_type'],
            'path' => $uploaded['key'],
            'url' => $uploaded['url'],
            'file_size' => $uploaded['file_size'],
            'file_hash' => $uploaded['hash'],
            'hash_type' => 'qiniu_etag',
            'width' => $uploaded['width'],
            'height' => $uploaded['height'],
            'visibility' => $context['visibility'] ?? 'public',
            'status' => 1,
            'metadata' => $metadata,
        ]);
    }

    /**
     * 前端直传七牛完成后，回传 key 等信息落库
     *
     * @param array{
     *   key: string,
     *   hash?: string,
     *   original_name?: string,
     *   mime_type?: string,
     *   file_size?: int,
     *   width?: ?int,
     *   height?: ?int,
     *   user_id?: ?int,
     *   admin_id?: ?int,
     *   visibility?: string
     * } $payload
     */
    public function storeDirectUpload(array $payload): File
    {
        $key = trim((string)($payload['key'] ?? ''));
        if ($key === '') {
            throw new BusinessException('缺少文件 key', 40014);
        }

        $exists = File::query()->where('disk', self::DISK_QINIU)->where('path', $key)->first();
        if ($exists) {
            return $exists;
        }

        $ext = strtolower(pathinfo($key, PATHINFO_EXTENSION) ?: 'bin');
        $this->qiniu->assertAllowedExtension($ext);
        if (!empty($payload['file_size'])) {
            $this->qiniu->assertMaxSize((int)$payload['file_size']);
        }

        return $this->createFileRecord([
            'user_id' => $payload['user_id'] ?? null,
            'admin_id' => $payload['admin_id'] ?? null,
            'disk' => self::DISK_QINIU,
            'original_name' => (string)($payload['original_name'] ?? basename($key)),
            'extension' => $ext,
            'mime_type' => (string)($payload['mime_type'] ?? ''),
            'path' => $key,
            'url' => $this->qiniu->getFileUrl($key),
            'file_size' => (int)($payload['file_size'] ?? 0),
            'file_hash' => (string)($payload['hash'] ?? ''),
            'hash_type' => 'qiniu_etag',
            'width' => $payload['width'] ?? null,
            'height' => $payload['height'] ?? null,
            'visibility' => $payload['visibility'] ?? 'public',
            'status' => 1,
            'metadata' => [
                'bucket' => (string)config('qiniu.bucket'),
                'direct_upload' => true,
            ],
        ]);
    }

    public function getUploadToken(?string $subdir = null, string $ext = 'bin', ?int $expires = null): array
    {
        $ext = ltrim(strtolower($ext), '.');
        $this->qiniu->assertAllowedExtension($ext);

        return $this->qiniu->getUploadToken(null, $expires, $subdir, $ext);
    }

    /**
     * 为已入库的百度网盘文件签发临时下载链
     */
    public function getBaiduDownloadUrl(File $file): string
    {
        if ((string)$file->disk !== self::DISK_BAIDU_PAN) {
            throw new BusinessException('该文件不是百度网盘存储', 40047);
        }

        $meta = is_array($file->metadata) ? $file->metadata : [];
        $fsId = (int)($meta['fs_id'] ?? 0);
        if ($fsId <= 0) {
            throw new BusinessException('文件缺少网盘 fs_id，无法签发下载', 40048);
        }

        return $this->baiduPan->getDownloadUrl($fsId);
    }

    /**
     * 从百度网盘已有文件导入到本地 files（按 fs_id 去重）
     *
     * @param array{admin_id?:?int,user_id?:?int,visibility?:string} $context
     */
    public function importBaiduPanFile(int $fsId, array $context = []): File
    {
        $exists = File::query()
            ->where('disk', self::DISK_BAIDU_PAN)
            ->where('metadata->fs_id', $fsId)
            ->first();
        if ($exists) {
            return $exists;
        }

        $remote = $this->baiduPan->resolveRemoteFile($fsId);

        $byPath = File::query()
            ->where('disk', self::DISK_BAIDU_PAN)
            ->where('path', $remote['path'])
            ->first();
        if ($byPath) {
            return $byPath;
        }

        return $this->createFileRecord([
            'user_id' => $context['user_id'] ?? null,
            'admin_id' => $context['admin_id'] ?? null,
            'disk' => self::DISK_BAIDU_PAN,
            'original_name' => $remote['original_name'],
            'extension' => $remote['extension'],
            'mime_type' => $remote['mime_type'],
            'path' => $remote['path'],
            'url' => $remote['url'],
            'file_size' => $remote['file_size'],
            'file_hash' => $remote['hash'],
            'hash_type' => 'content_md5',
            'width' => null,
            'height' => null,
            'visibility' => $context['visibility'] ?? 'private',
            'status' => 1,
            'metadata' => $remote['metadata'],
        ]);
    }

    /**
     * 将 files.metadata.archive.entries 写入 mo_resource_file_directories
     * （发布资源绑定压缩包时调用）
     */
    public function persistArchiveDirectories(
        int $resourceId,
        int $resourceFileRelationId,
        File $file,
        ?int $versionId = null,
        ?array $entries = null
    ): int {
        $meta = is_array($file->metadata) ? $file->metadata : [];
        $archive = is_array($meta['archive'] ?? null) ? $meta['archive'] : [];
        $entries = $entries ?? (is_array($archive['entries'] ?? null) ? $archive['entries'] : []);
        return $this->replaceArchiveDirectoryEntries(
            $resourceId,
            $resourceFileRelationId,
            $entries,
            $versionId
        );
    }

    /**
     * 用解析结果替换资源目录。历史资源可能只有网盘分享链接，因此文件关系允许为空。
     */
    public function replaceArchiveDirectoryEntries(
        int $resourceId,
        ?int $resourceFileRelationId,
        array $entries,
        ?int $versionId = null
    ): int {
        if ($entries === []) {
            return 0;
        }

        $deleteQuery = \app\common\model\ResourceFileDirectory::query()
            ->where('resource_id', $resourceId);
        if ($resourceFileRelationId !== null) {
            $deleteQuery->where('resource_file_id', $resourceFileRelationId);
        }
        $deleteQuery->delete();

        /** @var array<string, int> $pathToId */
        $pathToId = [];
        $created = 0;
        usort($entries, static fn($a, $b) => ((int)($a['depth'] ?? 0)) <=> ((int)($b['depth'] ?? 0)));

        foreach ($entries as $entry) {
            $path = (string)($entry['relative_path'] ?? '');
            if ($path === '') {
                continue;
            }
            $parentPath = str_contains($path, '/') ? substr($path, 0, (int)strrpos($path, '/')) : '';
            $parentId = ($parentPath !== '' && isset($pathToId[$parentPath])) ? $pathToId[$parentPath] : null;

            $node = \app\common\model\ResourceFileDirectory::query()->create([
                'resource_id' => $resourceId,
                'version_id' => $versionId,
                'resource_file_id' => $resourceFileRelationId,
                'parent_id' => $parentId,
                'node_type' => (string)($entry['node_type'] ?? 'file'),
                'name' => (string)($entry['name'] ?? basename($path)),
                'relative_path' => $path,
                'extension' => (string)($entry['extension'] ?? ''),
                'file_size' => (int)($entry['file_size'] ?? 0),
                'depth' => (int)($entry['depth'] ?? 1),
                'sort' => (int)($entry['sort'] ?? 0),
                'is_hidden' => (int)($entry['is_hidden'] ?? 0),
                'metadata' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $pathToId[$path] = (int)$node->id;
            $created++;
        }

        return $created;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function parseArchiveIfNeeded(string $localPath, string $ext): ?array
    {
        if (!in_array(strtolower($ext), self::ARCHIVE_EXT, true)) {
            return null;
        }

        try {
            return $this->archiveParser->parse($localPath, $ext);
        } catch (BusinessException $e) {
            return [
                'parse_status' => 'failed',
                'parse_error' => $e->getMessage(),
                'file_count' => 0,
                'dir_count' => 0,
                'total_size' => 0,
                'max_depth' => 0,
                'entries' => [],
                'tree' => [],
            ];
        } catch (\Throwable $e) {
            return [
                'parse_status' => 'failed',
                'parse_error' => '目录解析异常：' . $e->getMessage(),
                'file_count' => 0,
                'dir_count' => 0,
                'total_size' => 0,
                'max_depth' => 0,
                'entries' => [],
                'tree' => [],
            ];
        }
    }

    /**
     * @param UploadFile $file
     * @param string|null $explicitDisk qiniu|baidu_pan|auto|null
     */
    protected function resolveDisk(UploadFile $file, ?string $explicitDisk): string
    {
        $disk = strtolower(trim((string)($explicitDisk ?? '')));
        if ($disk === '' || $disk === 'auto') {
            $ext = strtolower((string)($file->getUploadExtension() ?: ''));
            $mime = strtolower((string)($file->getUploadMimeType() ?: ''));
            if (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true)) {
                return self::DISK_QINIU;
            }
            if (in_array($ext, self::ARCHIVE_EXT, true)) {
                return self::DISK_BAIDU_PAN;
            }

            return self::DISK_QINIU;
        }

        if (!in_array($disk, [self::DISK_QINIU, self::DISK_BAIDU_PAN], true)) {
            throw new BusinessException('不支持的存储磁盘：' . $disk, 40049);
        }

        return $disk;
    }

    protected function createFileRecord(array $data): File
    {
        $extension = strtolower((string)($data['extension'] ?? 'bin'));
        $fileName = basename((string)$data['path']);

        /** @var File $file */
        $file = File::query()->create([
            'file_no' => $this->generateFileNo(),
            'user_id' => $data['user_id'] ?? null,
            'admin_id' => $data['admin_id'] ?? null,
            'disk' => $data['disk'] ?? self::DISK_QINIU,
            'file_type' => $this->detectFileType($extension, (string)($data['mime_type'] ?? '')),
            'original_name' => (string)($data['original_name'] ?? $fileName),
            'file_name' => $fileName,
            'extension' => $extension,
            'mime_type' => (string)($data['mime_type'] ?? ''),
            'path' => (string)$data['path'],
            'url' => (string)($data['url'] ?? ''),
            'file_size' => (int)($data['file_size'] ?? 0),
            'file_hash' => (string)($data['file_hash'] ?? ''),
            'hash_type' => (string)($data['hash_type'] ?? 'qiniu_etag'),
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'duration' => $data['duration'] ?? null,
            'visibility' => (string)($data['visibility'] ?? 'public'),
            'status' => (int)($data['status'] ?? 1),
            'reference_count' => 0,
            'metadata' => $data['metadata'] ?? null,
        ]);

        return $file;
    }

    protected function generateFileNo(): string
    {
        return 'F' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
    }

    protected function detectFileType(string $extension, string $mimeType): string
    {
        $extension = strtolower($extension);
        $mimeType = strtolower($mimeType);

        if (str_starts_with($mimeType, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true)) {
            return 'image';
        }
        if (str_starts_with($mimeType, 'video/') || in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm'], true)) {
            return 'video';
        }
        if (str_starts_with($mimeType, 'audio/') || in_array($extension, ['mp3', 'wav', 'aac', 'flac', 'ogg'], true)) {
            return 'audio';
        }
        if (in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz'], true)) {
            return 'archive';
        }
        if (in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'md'], true)) {
            return 'document';
        }

        return 'other';
    }
}

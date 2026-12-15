<?php

namespace app\admin\baiduPan\logic;

use app\common\BasicLogic;
use app\common\model\File;
use app\common\service\BaiduPanUploadService;
use app\common\service\FileService;

class BaiduPanLogic extends BasicLogic
{
    public function __construct(
        protected BaiduPanUploadService $baiduPan = new BaiduPanUploadService(),
        protected FileService $files = new FileService()
    ) {
    }

    public function authorizeUrl(): array
    {
        return ['url' => $this->baiduPan->getAuthorizeUrl()];
    }

    public function status(): array
    {
        return $this->baiduPan->connectionStatus(true);
    }

    public function handleCallback(string $code): array
    {
        return $this->baiduPan->handleOAuthCallback($code);
    }

    public function unbind(): void
    {
        $this->baiduPan->unbind();
    }

    public function downloadUrl(int $fsId): array
    {
        return [
            'url' => $this->baiduPan->getDownloadUrl($fsId),
            'fs_id' => $fsId,
        ];
    }

    /**
     * 创建百度网盘分享链接（供发布页写入 download_links）
     *
     * @return array{provider:string,name:string,url:string,access_code:string,period:int,fs_id:int,share_id:?string,expired_at:?string}
     */
    public function createShare(int $fsId, int $period = 0, string $password = '', string $name = ''): array
    {
        $shared = $this->baiduPan->createShareLink($fsId, $period, $password);
        $label = trim($name);
        if ($label === '') {
            $label = '百度网盘';
        }

        return [
            'provider' => 'baidu',
            'name' => $label,
            'url' => (string)$shared['url'],
            'access_code' => (string)$shared['access_code'],
            'period' => (int)$shared['period'],
            'fs_id' => $fsId,
            'share_id' => $shared['share_id'],
            'expired_at' => $shared['expired_at'],
        ];
    }

    /**
     * @return array{dir:string,root_dir:string,keyword:string,items:list<array<string,mixed>>,has_more:bool}
     */
    public function browse(?string $dir = null, ?string $keyword = null, int $start = 0, int $limit = 100): array
    {
        return $this->baiduPan->browse($dir, $keyword, $start, $limit);
    }

    /**
     * @param list<int> $fsIds
     * @return list<array<string, mixed>>
     */
    public function importFiles(array $fsIds, ?int $adminId = null): array
    {
        $out = [];
        foreach ($fsIds as $fsId) {
            $fsId = (int)$fsId;
            if ($fsId <= 0) {
                continue;
            }
            $file = $this->files->importBaiduPanFile($fsId, [
                'admin_id' => $adminId,
                'visibility' => 'private',
            ]);
            $out[] = $this->formatFile($file);
        }

        if ($out === []) {
            throw new \app\common\exception\BusinessException('请选择要导入的网盘文件', 40052);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatFile(File $file): array
    {
        $size = (int)$file->file_size;

        return [
            'id' => (int)$file->id,
            'file_no' => (string)$file->file_no,
            'disk' => (string)$file->disk,
            'file_type' => (string)$file->file_type,
            'original_name' => (string)$file->original_name,
            'file_name' => (string)$file->file_name,
            'extension' => (string)$file->extension,
            'mime_type' => (string)$file->mime_type,
            'path' => (string)$file->path,
            'url' => (string)$file->url,
            'file_size' => $size,
            'file_size_text' => $this->formatSize($size),
            'width' => $file->width !== null ? (int)$file->width : null,
            'height' => $file->height !== null ? (int)$file->height : null,
            'visibility' => (string)$file->visibility,
            'status' => (int)$file->status,
            'reference_count' => (int)$file->reference_count,
            'admin_id' => $file->admin_id !== null ? (int)$file->admin_id : null,
            'user_id' => $file->user_id !== null ? (int)$file->user_id : null,
            'metadata' => is_array($file->metadata) ? $file->metadata : null,
            'created_at' => $file->created_at ? (string)$file->created_at : '',
            'updated_at' => $file->updated_at ? (string)$file->updated_at : '',
        ];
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

<?php

namespace app\api\upload\logic;

use app\common\BasicLogic;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\service\FileService;
use Webman\Http\UploadFile;

class UploadLogic extends BasicLogic
{
    /** @var list<string> */
    protected const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(
        protected FileService $fileService = new FileService()
    ) {
    }

    /**
     * C 端仅允许上传图片（头像等）
     *
     * @return array<string, mixed>
     */
    public function uploadImage(UploadFile $file, int $userId, ?string $subdir = 'avatar'): array
    {
        $ext = strtolower((string)($file->getUploadExtension() ?: ''));
        if (!in_array($ext, self::IMAGE_EXT, true)) {
            throw new BusinessException('仅支持 JPG、PNG、GIF、WEBP 图片', 42210);
        }

        $mime = strtolower((string)($file->getUploadMimeType() ?: ''));
        if ($mime !== '' && !str_starts_with($mime, 'image/')) {
            throw new BusinessException('文件类型不正确', 42210);
        }

        $subdir = trim((string)$subdir);
        if ($subdir === '' || !preg_match('/^[a-z0-9_\-]{1,32}$/i', $subdir)) {
            $subdir = 'avatar';
        }

        $record = $this->fileService->uploadAndStore($file, [
            'user_id' => $userId,
            'subdir' => $subdir,
            'visibility' => 'public',
            'disk' => FileService::DISK_QINIU,
        ]);

        if ((string)$record->file_type !== 'image') {
            throw new BusinessException('仅支持上传图片文件', 42210);
        }

        return $this->formatFile($record);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatFile(File $file): array
    {
        return [
            'id' => (int)$file->id,
            'file_no' => (string)$file->file_no,
            'disk' => (string)$file->disk,
            'file_type' => (string)$file->file_type,
            'original_name' => (string)$file->original_name,
            'extension' => (string)$file->extension,
            'mime_type' => (string)$file->mime_type,
            'path' => (string)$file->path,
            'url' => (string)$file->url,
            'file_size' => (int)$file->file_size,
            'width' => $file->width !== null ? (int)$file->width : null,
            'height' => $file->height !== null ? (int)$file->height : null,
            'status' => (int)$file->status,
            'created_at' => $file->created_at ? (string)$file->created_at : null,
        ];
    }
}

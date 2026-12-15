<?php

namespace app\admin\upload\logic;

use app\common\BasicLogic;
use app\common\model\File;
use app\common\service\FileService;
use Webman\Http\UploadFile;

class UploadLogic extends BasicLogic
{
    public function __construct(
        protected FileService $fileService = new FileService()
    ) {
    }

    public function token(?string $subdir = null, string $ext = 'bin'): array
    {
        return $this->fileService->getUploadToken($subdir, $ext);
    }

    public function upload(UploadFile $file, ?string $subdir = null, ?int $adminId = null): array
    {
        $record = $this->fileService->uploadAndStore($file, [
            'admin_id' => $adminId,
            'subdir' => $subdir,
            'visibility' => 'public',
        ]);

        return $this->formatFile($record);
    }

    public function complete(array $payload, ?int $adminId = null): array
    {
        $payload['admin_id'] = $adminId;
        $record = $this->fileService->storeDirectUpload($payload);

        return $this->formatFile($record);
    }

    protected function formatFile(File $file): array
    {
        return [
            'id' => $file->id,
            'file_no' => $file->file_no,
            'disk' => $file->disk,
            'file_type' => $file->file_type,
            'original_name' => $file->original_name,
            'extension' => $file->extension,
            'mime_type' => $file->mime_type,
            'path' => $file->path,
            'url' => $file->url,
            'file_size' => $file->file_size,
            'width' => $file->width,
            'height' => $file->height,
            'status' => $file->status,
            'created_at' => (string)$file->created_at,
        ];
    }
}

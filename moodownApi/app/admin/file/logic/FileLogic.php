<?php

namespace app\admin\file\logic;

use app\common\BasicLogic;
use Webman\Http\UploadFile;

class FileLogic extends BasicLogic
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listFiles(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listFiles($filters, $page, $pageSize);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function upload(UploadFile $file, ?string $subdir = null, ?int $adminId = null, ?string $disk = null): array
    {
        return $this->service->upload($file, $subdir, $adminId, $disk);
    }

    public function destroy(int $id): void
    {
        $this->service->destroy($id);
    }

    public function downloadUrl(int $id): array
    {
        return $this->service->downloadUrl($id);
    }
}

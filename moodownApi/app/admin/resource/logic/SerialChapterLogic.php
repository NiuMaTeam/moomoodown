<?php

namespace app\admin\resource\logic;

use app\common\BasicLogic;

class SerialChapterLogic extends BasicLogic
{
    /**
     * @return array<string, mixed>
     */
    public function overview(int $resourceId): array
    {
        return $this->service->overview($resourceId);
    }

    /**
     * @return array<string, mixed>
     */
    public function importFromPackage(int $resourceId): array
    {
        return $this->service->importFromPackage($resourceId);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createManual(int $resourceId, array $data): array
    {
        return $this->service->createManual($resourceId, $data);
    }

    public function batchAccess(int $resourceId, array $data): array
    {
        return $this->service->batchAccess($resourceId, $data);
    }

    public function destroy(int $resourceId, int $chapterId): void
    {
        $this->service->destroy($resourceId, $chapterId);
    }
}

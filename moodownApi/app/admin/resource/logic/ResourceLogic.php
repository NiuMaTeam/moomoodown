<?php

namespace app\admin\resource\logic;

use app\common\BasicLogic;

class ResourceLogic extends BasicLogic
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listResources(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listResources($filters, $page, $pageSize);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function publish(array $data): array
    {
        return $this->service->publish($data);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        return $this->service->update($id, $data);
    }

    public function rebuildFileTree(int $id, \Webman\Http\UploadFile $file): array
    {
        return $this->service->rebuildFileTree($id, $file);
    }

    public function destroy(int $id): void
    {
        $this->service->destroy($id);
    }

    public function approve(int $id): array
    {
        return $this->service->approve($id);
    }

    public function reject(int $id, string $reason): array
    {
        return $this->service->reject($id, $reason);
    }

    public function offline(int $id, ?string $reason = null): array
    {
        return $this->service->offline($id, $reason);
    }
}

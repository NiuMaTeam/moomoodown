<?php

namespace app\admin\banner\logic;

use app\common\BasicLogic;

class BannerLogic extends BasicLogic
{
    public function listBanners(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listBanners($filters, $page, $pageSize);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function create(array $data): array
    {
        return $this->service->create($data);
    }

    public function update(int $id, array $data): array
    {
        return $this->service->update($id, $data);
    }

    public function updateStatus(int $id, int $status): array
    {
        return $this->service->updateStatus($id, $status);
    }

    public function destroy(int $id): void
    {
        $this->service->destroy($id);
    }
}

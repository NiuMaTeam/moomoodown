<?php

namespace app\admin\homeSection\logic;

use app\common\BasicLogic;

class HomeSectionLogic extends BasicLogic
{
    public function listSections(?int $status = null): array
    {
        return $this->service->listSections($status);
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

    public function saveItems(int $sectionId, array $items): array
    {
        return $this->service->saveItems($sectionId, $items);
    }

    public function reorder(array $items): void
    {
        $this->service->reorder($items);
    }
}

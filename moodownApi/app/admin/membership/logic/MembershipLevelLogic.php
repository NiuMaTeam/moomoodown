<?php

namespace app\admin\membership\logic;

use app\common\BasicLogic;

class MembershipLevelLogic extends BasicLogic
{
    public function listLevels(?int $status = null): array
    {
        return $this->service->listLevels($status);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function createLevel(array $data): array
    {
        return $this->service->create($data);
    }

    public function updateLevel(int $id, array $data): array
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

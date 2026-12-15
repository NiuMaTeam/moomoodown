<?php

namespace app\admin\friendLink\logic;

use app\common\BasicLogic;

class FriendLinkLogic extends BasicLogic
{
    public function items(array $filters, int $page, int $pageSize): array { return $this->service->items($filters, $page, $pageSize); }
    public function create(array $data): array { return $this->service->create($data); }
    public function update(int $id, array $data): array { return $this->service->update($id, $data); }
    public function updateStatus(int $id, int $status): array { return $this->service->updateStatus($id, $status); }
    public function destroy(int $id): void { $this->service->destroy($id); }
}

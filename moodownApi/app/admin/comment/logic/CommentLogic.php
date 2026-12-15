<?php

namespace app\admin\comment\logic;

use app\common\BasicLogic;

class CommentLogic extends BasicLogic
{
    public function listComments(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listComments($filters, $page, $pageSize);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function approve(int $id): array
    {
        return $this->service->approve($id);
    }

    public function hide(int $id): array
    {
        return $this->service->hide($id);
    }

    public function reject(int $id): array
    {
        return $this->service->reject($id);
    }

    public function updateStatus(int $id, int $status): array
    {
        return $this->service->updateStatus($id, $status);
    }

    public function batchStatus(array $ids, int $status): int
    {
        return $this->service->batchStatus($ids, $status);
    }

    public function destroy(int $id): void
    {
        $this->service->destroy($id);
    }

    public function riskConfig(): array
    {
        return $this->service->riskConfig();
    }
}

<?php

namespace app\admin\order\logic;

use app\common\BasicLogic;

class OrderLogic extends BasicLogic
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listOrders(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listOrders($filters, $page, $pageSize);
    }

    public function detail(int $id, string $channel): array
    {
        return $this->service->detail($id, $channel);
    }

    public function close(int $id, string $channel, ?string $reason = null): array
    {
        return $this->service->close($id, $channel, $reason);
    }

    public function refund(int $id, string $channel, string $reason): array
    {
        return $this->service->refund($id, $channel, $reason);
    }
}

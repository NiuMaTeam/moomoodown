<?php

namespace app\admin\dashboard\logic;

use app\common\BasicLogic;

class DashboardLogic extends BasicLogic
{
    public function summary(): array
    {
        return $this->service->summary();
    }

    public function trends(string $range): array
    {
        return $this->service->trends($range);
    }
}

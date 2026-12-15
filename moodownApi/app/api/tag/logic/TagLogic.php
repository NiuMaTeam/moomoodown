<?php

namespace app\api\tag\logic;

use app\common\BasicLogic;

class TagLogic extends BasicLogic
{
    public function show(string $slug): array
    {
        return $this->service->showBySlug($slug);
    }

    public function resources(string $slug, array $filters, int $page, int $pageSize): array
    {
        return $this->service->resourcesBySlug($slug, $filters, $page, $pageSize);
    }
}

<?php

namespace app\api\category\logic;

use app\common\BasicLogic;

class CategoryLogic extends BasicLogic
{
    public function tree(): array
    {
        return $this->service->tree();
    }

    public function show(string $slug): array
    {
        return $this->service->showBySlug($slug);
    }

    public function resources(string $slug, array $filters, int $page, int $pageSize): array
    {
        return $this->service->resourcesBySlug($slug, $filters, $page, $pageSize);
    }
}

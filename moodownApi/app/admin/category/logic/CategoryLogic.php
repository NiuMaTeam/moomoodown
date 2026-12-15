<?php

namespace app\admin\category\logic;

use app\common\BasicLogic;

class CategoryLogic extends BasicLogic
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listCategories(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listCategories($filters, $page, $pageSize);
    }

    public function tree(?int $status = null): array
    {
        return $this->service->tree($status);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function createCategory(array $payload): array
    {
        return $this->service->createCategory($payload);
    }

    public function updateCategory(int $id, array $payload): array
    {
        return $this->service->updateCategory($id, $payload);
    }

    public function deleteCategory(int $id): void
    {
        $this->service->deleteCategory($id);
    }

    public function getPageConfig(int $id): array
    {
        return $this->service->getPageConfig($id);
    }

    public function savePageConfig(int $id, array $payload): array
    {
        return $this->service->savePageConfig($id, $payload);
    }
}

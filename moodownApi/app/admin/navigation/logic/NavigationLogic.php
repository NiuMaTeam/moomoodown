<?php

namespace app\admin\navigation\logic;

use app\common\BasicLogic;

class NavigationLogic extends BasicLogic
{
    public function tree(string $location): array
    {
        return $this->service->tree($location);
    }

    public function create(array $data): array
    {
        return $this->service->create($data);
    }

    public function update(int $id, array $data): array
    {
        return $this->service->update($id, $data);
    }

    public function destroy(int $id): void
    {
        $this->service->destroy($id);
    }

    public function reorder(array $payload): array
    {
        return $this->service->reorder($payload);
    }

    public function createFromCategories(string $location, array $categoryIds, ?int $parentId = null): array
    {
        return $this->service->createFromCategories($location, $categoryIds, $parentId);
    }

    public function copyFrom(string $targetLocation, string $sourceLocation = 'header', bool $replace = true): array
    {
        return $this->service->copyFrom($targetLocation, $sourceLocation, $replace);
    }
}

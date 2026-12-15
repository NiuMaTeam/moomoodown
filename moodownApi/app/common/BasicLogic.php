<?php

namespace app\common;

/**
 * Logic 基类：处理业务流程，并自动注入同名 Service。
 *
 * 约定（支持模块目录）：
 * app\admin\system\logic\AdminUserLogic -> app\admin\system\service\AdminUserService
 * app\admin\auth\logic\AuthLogic -> app\admin\auth\service\AuthService
 *
 * 简单 CRUD 可透传 Service；复杂业务在子类覆盖/扩展，不要只做空转发。
 */
class BasicLogic
{
    protected mixed $service = null;

    public function __construct()
    {
        $serviceClass = str_replace(
            ['\\logic\\', 'Logic'],
            ['\\service\\', 'Service'],
            static::class
        );

        if (class_exists($serviceClass)) {
            $this->service = new $serviceClass();
        }
    }

    public function getIndex(array $where = [], array $with = [], array $columns = ['*'], array $options = []): array
    {
        return $this->service->getIndex($where, $with, $columns, $options);
    }

    public function getOneByWhere(array $where = [], array $with = [], array $columns = ['*'], array $options = []): array
    {
        return $this->service->getOneByWhere($where, $with, $columns, $options);
    }

    public function create(array $data): array
    {
        return $this->service->create($data);
    }

    public function updateByWhere(array $where, array $data, array $options = []): int
    {
        return $this->service->updateByWhere($where, $data, $options);
    }

    public function destroyByWhere(array $where, array $options = []): int
    {
        return $this->service->destroyByWhere($where, $options);
    }
}

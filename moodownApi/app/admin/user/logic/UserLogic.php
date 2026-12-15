<?php

namespace app\admin\user\logic;

use app\common\BasicLogic;

class UserLogic extends BasicLogic
{
    /**
     * @return array{items:array,pagination:array}
     */
    public function listUsers(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listUsers($filters, $page, $pageSize);
    }

    public function detail(int $id): array
    {
        return $this->service->detail($id);
    }

    public function updateStatus(int $id, int $status): array
    {
        return $this->service->updateStatus($id, $status);
    }

    public function grantMembership(int $userId, array $params, ?int $adminId = null): array
    {
        return $this->service->grantMembership($userId, $params, $adminId);
    }

    public function cancelMembership(int $userId, ?int $adminId = null): array
    {
        return $this->service->cancelMembership($userId, $adminId);
    }

    public function cancelVerification(int $userId, ?int $adminId = null): array
    {
        return $this->service->cancelVerification($userId, $adminId);
    }

    public function resetPassword(int $userId, string $password, ?int $adminId = null): array
    {
        return $this->service->resetPassword($userId, $password, $adminId);
    }
}

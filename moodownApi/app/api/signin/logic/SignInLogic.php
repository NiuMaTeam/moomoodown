<?php

namespace app\api\signin\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use app\common\exception\BusinessException;
use support\Request;

class SignInLogic extends BasicLogic
{
    public function status(Request $request): array
    {
        return $this->service->status($this->requireUserId($request));
    }

    public function calendar(Request $request, array $params): array
    {
        $year = (int)($params['year'] ?? date('Y'));
        $month = (int)($params['month'] ?? date('n'));

        return $this->service->calendar($this->requireUserId($request), $year, $month);
    }

    public function checkIn(Request $request): array
    {
        return $this->service->checkIn($this->requireUserId($request), $request);
    }

    protected function requireUserId(Request $request): int
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new BusinessException('请先登录', 40301);
        }

        return $userId;
    }
}

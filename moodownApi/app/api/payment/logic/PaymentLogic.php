<?php

namespace app\api\payment\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use support\Request;

class PaymentLogic extends BasicLogic
{
    /** 需登录：路由已挂 ApiAuthMiddleware */
    private function uid(Request $r): int
    {
        return ApiPresenter::authId($r);
    }

    public function recharge(Request $r, float $amount, string $clientType): array
    {
        return $this->service->createRecharge($this->uid($r), $amount, $clientType);
    }

    public function purchaseResource(Request $r, int $resourceId, string $clientType, string $payMethod): array
    {
        return $this->service->createResourcePurchase($this->uid($r), $resourceId, $clientType, $payMethod);
    }

    public function status(Request $r, string $no): array
    {
        return $this->service->status($this->uid($r), $no);
    }

    public function account(Request $r, int $page = 1, int $pageSize = 10): array
    {
        return $this->service->account($this->uid($r), $page, $pageSize);
    }

    public function bindWithdrawAccount(Request $r, array $data): array
    {
        return $this->service->bindWithdrawAccount($this->uid($r), $data);
    }

    public function withdraw(Request $r, float $amount, string $remark): array
    {
        return $this->service->withdraw($this->uid($r), $amount, $remark);
    }

    public function alipayNotify(Request $r): string
    {
        return $this->service->notify($r);
    }

    public function alipayReturn(Request $r): string
    {
        return $this->service->returnUrl($r);
    }
}

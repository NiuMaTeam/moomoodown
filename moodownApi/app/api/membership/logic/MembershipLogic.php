<?php

namespace app\api\membership\logic;

use app\api\payment\service\PaymentService;
use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use app\common\exception\BusinessException;
use app\common\service\ConfigService;
use support\Request;

class MembershipLogic extends BasicLogic
{
    public function levels(): array
    {
        return $this->service->levels();
    }

    /**
     * 需登录：路由已挂 ApiAuthMiddleware
     */
    public function purchase(Request $request, array $params): array
    {
        $userId = ApiPresenter::authId($request);
        $levelId = (int)$params['membership_level_id'];
        $clientType = (string)($params['client_type'] ?? 'pc');
        $payMethod = strtolower(trim((string)($params['pay_method'] ?? 'alipay')));
        if ($payMethod === '') {
            $payMethod = 'alipay';
        }

        $this->assertPayMethodEnabled($payMethod);

        if ($payMethod === 'balance') {
            $result = $this->service->purchase($userId, $levelId);
            return array_merge($result, ['mode' => 'balance', 'pay_method' => 'balance']);
        }

        if ($payMethod === 'wechat') {
            throw new BusinessException('微信支付即将开放，请先使用支付宝或余额支付', 42263);
        }

        $result = (new PaymentService())->createMembership($userId, $levelId, $clientType);
        return array_merge($result, ['pay_method' => 'alipay']);
    }

    protected function assertPayMethodEnabled(string $payMethod): void
    {
        $cfg = new ConfigService();
        $cfg->refresh();

        if ($payMethod === 'balance') {
            return;
        }

        if (!$cfg->getBool('payment.enabled', false)) {
            throw new BusinessException('在线支付暂未启用', 42260);
        }

        if ($payMethod === 'alipay' && !$cfg->getBool('payment.alipay_enabled', false)) {
            throw new BusinessException('支付宝支付暂未启用', 42260);
        }

        if ($payMethod === 'wechat' && !$cfg->getBool('payment.wechat_enabled', false)) {
            throw new BusinessException('微信支付暂未启用', 42260);
        }
    }
}

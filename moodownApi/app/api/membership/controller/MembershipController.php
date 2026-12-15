<?php
namespace app\api\membership\controller;
use app\common\BasicController;
use support\Request;
class MembershipController extends BasicController
{
    public function index() { return $this->success($this->logic->levels()); }
    public function purchase(Request $request)
    {
        $params = $this->validate($request, [
            'membership_level_id' => 'required|integer|min:1',
            'client_type' => 'nullable|string|in:pc,mobile',
            'pay_method' => 'nullable|string|in:alipay,wechat,balance',
        ]);
        return $this->success($this->logic->purchase($request, $params), '会员订单已创建');
    }
}

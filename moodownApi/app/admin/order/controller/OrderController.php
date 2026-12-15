<?php

namespace app\admin\order\controller;

use app\common\BasicController;
use support\Request;

/**
 * 后台订单管理（资源订单 + 会员订单）
 */
class OrderController extends BasicController
{
    /**
     * 订单列表
     * GET /admin/orders
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'channel' => 'nullable|string|in:all,commerce,membership,payment',
            'source' => 'nullable|string|in:all,purchase,admin_gift',
            'status' => 'nullable|integer|in:0,1,2,3,4,5',
            'order_type' => 'nullable|string|max:32',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => 'nullable|date_format:Y-m-d',
        ]);

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listOrders($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * 订单详情
     * GET /admin/orders/{id}?channel=commerce|membership
     */
    public function show(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'channel' => 'required|string|in:commerce,membership,payment',
        ]);

        return $this->success($this->logic->detail($id, (string)$params['channel']));
    }

    /**
     * 关闭待支付订单
     * POST /admin/orders/{id}/close
     */
    public function close(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'channel' => 'required|string|in:commerce,membership,payment',
            'reason' => 'nullable|string|max:255',
        ]);

        $data = $this->logic->close(
            $id,
            (string)$params['channel'],
            isset($params['reason']) ? (string)$params['reason'] : null
        );

        return $this->success($data, '订单已关闭');
    }

    /**
     * 退款标记（不调支付通道，仅改状态）
     * POST /admin/orders/{id}/refund
     */
    public function refund(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'channel' => 'required|string|in:commerce,membership,payment',
            'reason' => 'required|string|max:255',
        ]);

        $data = $this->logic->refund($id, (string)$params['channel'], (string)$params['reason']);

        return $this->success($data, '已标记退款');
    }
}

<?php

namespace app\admin\membership\controller;

use app\common\BasicController;
use support\Request;

/**
 * VIP / 付费会员档位
 */
class MembershipLevelController extends BasicController
{
    /**
     * GET /admin/membership-levels
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'status' => 'nullable|integer|in:0,1',
        ]);

        $status = isset($params['status']) && $params['status'] !== ''
            ? (int)$params['status']
            : null;

        return $this->success($this->logic->listLevels($status));
    }

    /**
     * GET /admin/membership-levels/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * POST /admin/membership-levels
     */
    public function store(Request $request)
    {
        $params = $this->levelPayload($request);
        return $this->success($this->logic->createLevel($params), '创建成功');
    }

    /**
     * PUT /admin/membership-levels/{id}
     */
    public function update(Request $request, int $id)
    {
        $params = $this->levelPayload($request, true);
        return $this->success($this->logic->updateLevel($id, $params), '更新成功');
    }

    /**
     * PATCH /admin/membership-levels/{id}/status
     */
    public function updateStatus(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'status' => 'required|integer|in:0,1',
        ]);

        return $this->success($this->logic->updateStatus($id, (int)$params['status']), '状态已更新');
    }

    /**
     * DELETE /admin/membership-levels/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);
        return $this->success(null, '已删除');
    }

    private function levelPayload(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes|' : '';

        return $this->validate($request, [
            'code' => $req . 'required|string|max:30|regex:/^[a-z][a-z0-9_]*$/',
            'name' => $req . 'required|string|max:50',
            'icon_file_id' => 'nullable|integer|min:1',
            'color' => 'nullable|string|max:30',
            'price' => $req . 'required|numeric|min:0|max:999999',
            'original_price' => 'nullable|numeric|min:0|max:999999',
            'duration_days' => 'nullable|integer|min:0|max:36500',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'daily_points' => 'nullable|integer|min:0|max:999999',
            'daily_download_limit' => 'nullable|integer|min:0|max:999999',
            'benefits' => 'nullable',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
        ], [
            'code.regex' => '会员代码只能使用小写字母、数字和下划线，且以字母开头',
        ]);
    }
}

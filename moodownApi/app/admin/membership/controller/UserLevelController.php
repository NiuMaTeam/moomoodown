<?php

namespace app\admin\membership\controller;

use app\common\BasicController;
use support\Request;

/**
 * 用户成长等级
 */
class UserLevelController extends BasicController
{
    /**
     * GET /admin/user-levels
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

    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    public function store(Request $request)
    {
        return $this->success($this->logic->createLevel($this->levelPayload($request)), '创建成功');
    }

    public function update(Request $request, int $id)
    {
        return $this->success($this->logic->updateLevel($id, $this->levelPayload($request, true)), '更新成功');
    }

    public function updateStatus(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'status' => 'required|integer|in:0,1',
        ]);

        return $this->success($this->logic->updateStatus($id, (int)$params['status']), '状态已更新');
    }

    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);
        return $this->success(null, '已删除');
    }

    private function levelPayload(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes|' : '';

        return $this->validate($request, [
            'level' => $req . 'required|integer|min:1|max:9999',
            'name' => $req . 'required|string|max:50',
            'icon_file_id' => 'nullable|integer|min:1',
            'color' => 'nullable|string|max:30',
            'min_experience' => $req . 'required|integer|min:0|max:999999999',
            'max_experience' => 'nullable|integer|min:0|max:999999999',
            'benefits' => 'nullable',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
        ]);
    }
}

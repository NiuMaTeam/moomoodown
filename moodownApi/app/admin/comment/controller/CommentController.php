<?php

namespace app\admin\comment\controller;

use app\common\BasicController;
use support\Request;

class CommentController extends BasicController
{
    /**
     * GET /admin/comments
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'status' => 'nullable|integer|in:0,1,2,3',
            'resource_id' => 'nullable|integer|min:1',
            'user_id' => 'nullable|integer|min:1',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => 'nullable|date_format:Y-m-d',
        ]);

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listComments($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * GET /admin/comments/risk-config
     */
    public function riskConfig(Request $request)
    {
        return $this->success($this->logic->riskConfig());
    }

    /**
     * GET /admin/comments/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * POST /admin/comments/{id}/approve
     */
    public function approve(Request $request, int $id)
    {
        return $this->success($this->logic->approve($id), '已通过');
    }

    /**
     * POST /admin/comments/{id}/hide
     */
    public function hide(Request $request, int $id)
    {
        return $this->success($this->logic->hide($id), '已隐藏');
    }

    /**
     * POST /admin/comments/{id}/reject
     */
    public function reject(Request $request, int $id)
    {
        return $this->success($this->logic->reject($id), '已标为违规');
    }

    /**
     * PATCH /admin/comments/{id}/status
     */
    public function updateStatus(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'status' => 'required|integer|in:0,1,2,3',
        ]);
        return $this->success($this->logic->updateStatus($id, (int)$params['status']), '状态已更新');
    }

    /**
     * POST /admin/comments/batch-status
     */
    public function batchStatus(Request $request)
    {
        $params = $this->validate($request, [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|min:1',
            'status' => 'required|integer|in:0,1,2,3',
        ]);
        $count = $this->logic->batchStatus($params['ids'], (int)$params['status']);
        return $this->success(['updated' => $count], "已更新 {$count} 条");
    }

    /**
     * DELETE /admin/comments/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);
        return $this->success(null, '已删除');
    }
}

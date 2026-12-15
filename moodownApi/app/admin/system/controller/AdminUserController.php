<?php

namespace app\admin\system\controller;

use app\common\BasicController;
use support\Request;

/**
 * 管理员账号管理
 * GET /admin/admin-users
 */
class AdminUserController extends BasicController
{
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:50',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $where = [];
        if (isset($params['status']) && $params['status'] !== '') {
            $where['status'] = (int)$params['status'];
        }
        if (!empty($params['keyword'])) {
            $where[] = ['username', 'like', '%' . $params['keyword'] . '%'];
        }

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);

        $result = $this->logic->getIndex($where, [], ['*'], [
            'orderByRaw' => '`id` desc',
            'paginate' => [
                'is_page' => true,
                'page' => $page,
                'per_page' => $pageSize,
            ],
        ]);

        return $this->paginated(
            $result['data'] ?? [],
            (int)($result['current_page'] ?? $page),
            (int)($result['per_page'] ?? $pageSize),
            (int)($result['total'] ?? 0)
        );
    }
}

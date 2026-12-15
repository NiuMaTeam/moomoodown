<?php

namespace app\admin\user\controller;

use app\admin\auth\support\AdminAuth;
use app\common\BasicController;
use support\Request;

/**
 * 前台用户 / 会员管理
 */
class UserController extends BasicController
{
    /**
     * 用户列表
     * GET /admin/users
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:50',
            'status' => 'nullable|integer|in:0,1,2',
            'register_source' => 'nullable|string|max:30',
            'membership_status' => 'nullable|string|in:none,active,expired',
            'membership_level_id' => 'nullable|integer|min:1',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => 'nullable|date_format:Y-m-d',
        ]);

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listUsers($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * 用户详情
     * GET /admin/users/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * 更新用户状态
     * PATCH /admin/users/{id}/status
     */
    public function updateStatus(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'status' => 'required|integer|in:0,1,2',
        ]);

        $data = $this->logic->updateStatus($id, (int)$params['status']);

        return $this->success($data, '状态已更新');
    }

    /**
     * 开通 / 续期会员
     * POST /admin/users/{id}/membership
     */
    public function grantMembership(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'membership_level_id' => 'required|integer|min:1',
            'days' => 'nullable|integer|min:0|max:3650',
            'remark' => 'nullable|string|max:200',
        ]);

        $data = $this->logic->grantMembership($id, $params, AdminAuth::id($request));

        return $this->success($data, '会员已开通');
    }

    /**
     * 取消会员
     * DELETE /admin/users/{id}/membership
     */
    public function cancelMembership(Request $request, int $id)
    {
        $data = $this->logic->cancelMembership($id, AdminAuth::id($request));

        return $this->success($data, '会员已取消');
    }

    public function cancelVerification(Request $request, int $id)
    {
        return $this->success(
            $this->logic->cancelVerification($id, AdminAuth::id($request)),
            '用户认证已取消'
        );
    }

    /**
     * 重置密码
     * POST /admin/users/{id}/reset-password
     */
    public function resetPassword(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'password' => 'required|string|min:6|max:64',
            'password_confirmation' => 'required|string|same:password',
        ], [
            'password_confirmation.same' => '两次输入的密码不一致',
        ]);

        $data = $this->logic->resetPassword($id, (string)$params['password'], AdminAuth::id($request));

        return $this->success($data, '密码已重置');
    }
}

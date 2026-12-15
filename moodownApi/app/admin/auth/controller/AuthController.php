<?php

namespace app\admin\auth\controller;

use app\common\BasicController;
use app\common\service\CaptchaService;
use support\Request;

class AuthController extends BasicController
{
    /**
     * 图形验证码（后台密码错误后登录时使用）
     * GET /admin/auth/captcha
     */
    public function captcha(Request $request)
    {
        $service = new CaptchaService();
        $service->guardIssueRate((string)$request->getRealIp());

        return $this->success($service->issue('admin_login'));
    }
    /**
     * 管理员登录
     * POST /admin/auth/login
     */
    public function login(Request $request)
    {
        $params = $this->validate($request, [
            'username' => 'required|string|max:50',
            'password' => 'required|string|min:6|max:64',
        ], [
            'username.required' => '用户名不能为空',
            'password.required' => '密码不能为空',
        ]);

        $data = $this->logic->login($params['username'], $params['password'], $request);

        return $this->success($data, '登录成功');
    }

    /**
     * 当前管理员
     * GET /admin/auth/me
     */
    public function me(Request $request)
    {
        return $this->success($this->logic->me($request));
    }

    /**
     * 注销当前会话
     * POST /admin/auth/logout
     */
    public function logout(Request $request)
    {
        $this->logic->logout($request);
        return $this->success(null, '已退出登录');
    }

    /**
     * 刷新令牌
     * POST /admin/auth/refresh
     */
    public function refresh(Request $request)
    {
        $params = $this->validate($request, [
            'refresh_token' => 'required|string|min:20|max:200',
        ], [
            'refresh_token.required' => '刷新令牌不能为空',
        ]);

        $data = $this->logic->refresh($params['refresh_token'], $request);

        return $this->success($data, '刷新成功');
    }
}

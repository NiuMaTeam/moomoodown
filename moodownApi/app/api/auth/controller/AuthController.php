<?php

namespace app\api\auth\controller;

use app\api\auth\service\AuthService;
use app\common\BasicController;
use app\common\exception\BusinessException;
use app\common\service\CaptchaService;
use support\Request;

class AuthController extends BasicController
{
    /**
     * 图形验证码（密码错误后登录时使用）
     * GET /api/auth/captcha
     */
    public function captcha(Request $request)
    {
        $service = new CaptchaService();
        $service->guardIssueRate((string)$request->getRealIp());

        return $this->success($service->issue('login'));
    }
    /**
     * 发送邮箱验证码
     * POST /api/auth/email-code
     */
    public function sendEmailCode(Request $request)
    {
        $params = $this->validate($request, [
            'email' => 'required|email|max:191',
            'purpose' => 'required|string|in:register,login,reset_password,bind_email,change_email',
        ], [
            'email.required' => '邮箱不能为空',
            'email.email' => '邮箱格式不正确',
            'purpose.required' => '用途不能为空',
            'purpose.in' => '不支持的验证码用途',
        ]);

        $result = $this->logic->sendEmailCode(
            $params['email'],
            $params['purpose'],
            $request
        );

        return $this->success($result, '验证码已发送');
    }

    /**
     * 校验邮箱验证码
     * POST /api/auth/email-code/verify
     */
    public function verifyEmailCode(Request $request)
    {
        $params = $this->validate($request, [
            'email' => 'required|email|max:191',
            'purpose' => 'required|string|in:register,login,reset_password,bind_email,change_email',
            'code' => 'required|string|min:4|max:8',
        ], [
            'code.required' => '验证码不能为空',
        ]);

        $this->logic->verifyEmailCode(
            $params['email'],
            $params['purpose'],
            $params['code'],
            $request
        );

        return $this->success(null, '验证码正确');
    }

    /**
     * 用户注册（邮箱 + 验证码 + 密码）
     * POST /api/auth/register
     *
     * 隐藏蜜罐字段默认 website，前端勿绑定；机器人填写会被拒绝。
     */
    public function register(Request $request)
    {
        $params = $this->validate($request, [
            'email' => 'required|email|max:191',
            'code' => 'required|string|min:4|max:8',
            'password' => 'required|string|min:6|max:64|confirmed',
        ], [
            'email.required' => '邮箱不能为空',
            'email.email' => '邮箱格式不正确',
            'code.required' => '验证码不能为空',
            'password.required' => '密码不能为空',
            'password.min' => '密码至少 6 位',
            'password.confirmed' => '两次输入的密码不一致',
        ]);

        $data = $this->logic->register(
            $params['email'],
            $params['code'],
            $params['password'],
            $request
        );

        return $this->success($data, '注册成功');
    }

    /**
     * 用户登录（分场景）
     * POST /api/auth/login
     *
     * scene=password     → account + password
     * scene=email_code   → email + code
     */
    public function login(Request $request)
    {
        $params = $this->validate($request, [
            'scene' => 'required|string|in:password,email_code',
        ], [
            'scene.required' => '登录场景不能为空',
            'scene.in' => '不支持的登录场景',
        ]);

        $scene = $params['scene'];

        if ($scene === AuthService::SCENE_PASSWORD) {
            $params = array_merge($params, $this->validate($request, [
                'account' => 'required|string|max:191',
                'password' => 'required|string|min:6|max:64',
            ], [
                'account.required' => '账号不能为空',
                'password.required' => '密码不能为空',
            ]));
        } elseif ($scene === AuthService::SCENE_EMAIL_CODE) {
            $params = array_merge($params, $this->validate($request, [
                'email' => 'required|email|max:191',
                'code' => 'required|string|min:4|max:8',
            ], [
                'email.required' => '邮箱不能为空',
                'email.email' => '邮箱格式不正确',
                'code.required' => '验证码不能为空',
            ]));
        } else {
            throw new BusinessException('不支持的登录场景', 42203);
        }

        $data = $this->logic->login($scene, $params, $request);

        return $this->success($data, '登录成功');
    }

    /**
     * 当前登录用户
     * GET /api/auth/me
     */
    public function me(Request $request)
    {
        return $this->success($this->logic->me($request));
    }

    /**
     * 注销当前会话
     * POST /api/auth/logout
     */
    public function logout(Request $request)
    {
        $this->logic->logout($request);
        return $this->success(null, '已退出登录');
    }

    /**
     * 刷新令牌
     * POST /api/auth/refresh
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

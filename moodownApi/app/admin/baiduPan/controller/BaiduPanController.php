<?php

namespace app\admin\baiduPan\controller;

use app\admin\auth\support\AdminAuth;
use app\common\BasicController;
use support\Request;
use Webman\Http\Response;

/**
 * 平台百度网盘授权、浏览与导入
 */
class BaiduPanController extends BasicController
{
    /**
     * GET /admin/baidu-pan/status
     */
    public function status(Request $request)
    {
        return $this->success($this->logic->status());
    }

    /**
     * GET /admin/baidu-pan/oauth/url
     */
    public function authorizeUrl(Request $request)
    {
        return $this->success($this->logic->authorizeUrl());
    }

    /**
     * GET /admin/baidu-pan/oauth/callback
     * 百度授权回调（浏览器跳转，无登录态）
     */
    public function callback(Request $request): Response
    {
        $code = trim((string)$request->get('code', ''));
        $error = trim((string)$request->get('error', ''));
        $adminUi = rtrim((string)config('baidu_pan.admin_ui_url', 'http://127.0.0.1:5173'), '/');
        $target = $adminUi . '/settings/account-bind';

        if ($error !== '') {
            return redirect($target . '?baidu_pan=error&message=' . urlencode($error));
        }
        if ($code === '') {
            return redirect($target . '?baidu_pan=error&message=' . urlencode('缺少授权 code'));
        }

        try {
            $this->logic->handleCallback($code);
        } catch (\Throwable $e) {
            return redirect($target . '?baidu_pan=error&message=' . urlencode($e->getMessage()));
        }

        return redirect($target . '?baidu_pan=ok');
    }

    /**
     * POST /admin/baidu-pan/unbind
     */
    public function unbind(Request $request)
    {
        $this->logic->unbind();
        return $this->success(null, '已解除绑定');
    }

    /**
     * GET /admin/baidu-pan/files
     * 浏览 / 搜索应用目录内文件
     */
    public function files(Request $request)
    {
        $params = $this->validate($request, [
            'dir' => 'nullable|string|max:500',
            'keyword' => 'nullable|string|max:100',
            'start' => 'integer|min:0',
            'limit' => 'integer|min:1|max:200',
        ]);

        return $this->success($this->logic->browse(
            $params['dir'] ?? null,
            $params['keyword'] ?? null,
            (int)($params['start'] ?? 0),
            (int)($params['limit'] ?? 100)
        ));
    }

    /**
     * POST /admin/baidu-pan/import
     * 将网盘已有文件登记到本地文件库
     */
    public function import(Request $request)
    {
        $params = $this->validate($request, [
            'fs_ids' => 'required|array|min:1|max:20',
            'fs_ids.*' => 'integer|min:1',
        ]);

        $files = $this->logic->importFiles(
            array_map('intval', $params['fs_ids']),
            AdminAuth::id($request)
        );

        return $this->success(
            count($files) === 1 ? $files[0] : $files,
            '已从网盘导入'
        );
    }

    /**
     * POST /admin/baidu-pan/download-url
     * 内部签发临时 dlink（供联调 / 后续下载鉴权）
     */
    public function downloadUrl(Request $request)
    {
        $params = $this->validate($request, [
            'fs_id' => 'required|integer|min:1',
        ]);

        return $this->success($this->logic->downloadUrl((int)$params['fs_id']));
    }

    /**
     * POST /admin/baidu-pan/share
     * 创建对外分享链接（非临时 dlink）
     */
    public function share(Request $request)
    {
        $params = $this->validate($request, [
            'fs_id' => 'required|integer|min:1',
            'period' => 'nullable|integer|in:0,1,7,30',
            'password' => 'nullable|string|max:4',
            'name' => 'nullable|string|max:100',
        ]);

        $password = strtolower(trim((string)($params['password'] ?? '')));
        if (!preg_match('/^[a-z0-9]{4}$/', $password)) {
            $alphabet = '23456789abcdefghjkmnpqrstuvwxyz';
            $password = '';
            for ($i = 0; $i < 4; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        }

        return $this->success(
            $this->logic->createShare(
                (int)$params['fs_id'],
                (int)($params['period'] ?? 0),
                $password,
                (string)($params['name'] ?? '')
            ),
            '已生成分享链接'
        );
    }
}

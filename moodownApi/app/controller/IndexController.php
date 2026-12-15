<?php

namespace app\controller;

use support\Request;
use support\Response;

/**
 * 站点根路径与默认路由的兜底响应。
 *
 * 不返回任何框架欢迎页或版本信息，避免暴露后端技术栈；
 * 对外只暴露一个最小健康检查载荷，其余默认路由一律 404。
 */
class IndexController
{
    public function index(Request $request): Response
    {
        return json([
            'code' => 0,
            'message' => 'ok',
            'data' => [
                'service' => 'moodown-api',
                'status' => 'running',
            ],
        ]);
    }

    public function view(Request $request): Response
    {
        return $this->notFound();
    }

    public function json(Request $request): Response
    {
        return $this->index($request);
    }

    protected function notFound(): Response
    {
        return json(['code' => 40401, 'message' => '接口不存在'])->withStatus(404);
    }
}

<?php

namespace app\api\site\controller;

use app\common\BasicController;
use support\Request;

class SiteController extends BasicController
{
    /**
     * 站点基础信息 / SEO（前台启动优先加载）
     * GET /api/site
     */
    public function index(Request $request)
    {
        return $this->success($this->logic->bootstrap());
    }
}

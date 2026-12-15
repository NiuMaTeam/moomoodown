<?php

namespace app\admin\dashboard\controller;

use app\common\BasicController;
use support\Request;

class DashboardController extends BasicController
{
    /**
     * GET /admin/dashboard/summary
     */
    public function summary(Request $request)
    {
        return $this->success($this->logic->summary());
    }

    /**
     * GET /admin/dashboard/trends?range=7d|30d|90d|year
     */
    public function trends(Request $request)
    {
        $params = $this->validate($request, [
            'range' => 'nullable|string|in:7d,30d,90d,year',
        ]);

        return $this->success($this->logic->trends((string)($params['range'] ?? '30d')));
    }
}

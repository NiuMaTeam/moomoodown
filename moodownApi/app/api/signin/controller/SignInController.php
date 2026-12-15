<?php

namespace app\api\signin\controller;

use app\common\BasicController;
use support\Request;

class SignInController extends BasicController
{
    /**
     * GET /api/signin/status
     */
    public function status(Request $request)
    {
        return $this->success($this->logic->status($request));
    }

    /**
     * GET /api/signin/calendar
     */
    public function calendar(Request $request)
    {
        $params = $this->validate($request, [
            'year' => 'nullable|integer|min:2000|max:2100',
            'month' => 'nullable|integer|min:1|max:12',
        ]);

        return $this->success($this->logic->calendar($request, $params));
    }

    /**
     * POST /api/signin
     */
    public function checkIn(Request $request)
    {
        return $this->success($this->logic->checkIn($request), '签到成功');
    }
}

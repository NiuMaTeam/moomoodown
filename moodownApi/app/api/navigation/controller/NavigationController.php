<?php

namespace app\api\navigation\controller;

use app\common\BasicController;
use support\Request;

class NavigationController extends BasicController
{
    /**
     * GET /api/navigations?location=header
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'location' => 'required|string|in:header,footer,mobile,user_center',
        ], [
            'location.required' => '请指定导航位置',
        ]);

        return $this->success($this->logic->tree((string)$params['location'], $request));
    }
}

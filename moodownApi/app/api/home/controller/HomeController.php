<?php

namespace app\api\home\controller;

use app\common\BasicController;
use support\Request;

class HomeController extends BasicController
{
    /**
     * GET /api/home
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'position' => 'nullable|string|max:50',
        ]);

        return $this->success(
            $this->logic->index((string)($params['position'] ?? 'home'))
        );
    }
}

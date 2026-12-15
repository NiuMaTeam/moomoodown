<?php

namespace app\api\home\controller;

use support\Request;

class IndexController
{
    public function index(Request $request)
    {
        return json(['code' => 0, 'msg' => 'api ok']);
    }
}

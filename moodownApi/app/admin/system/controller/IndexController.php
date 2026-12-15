<?php

namespace app\admin\system\controller;

use support\Request;

class IndexController
{
    public function index(Request $request)
    {
        return 'admin home';
    }
}

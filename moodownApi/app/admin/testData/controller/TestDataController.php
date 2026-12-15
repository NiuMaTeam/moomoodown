<?php

namespace app\admin\testData\controller;

use app\common\BasicController;
use support\Request;

class TestDataController extends BasicController
{
    public function summary(Request $request)
    {
        return $this->success($this->logic->summary());
    }

    public function generate(Request $request)
    {
        $params = $this->validate($request, ['confirmation'=>'required|string|in:生成测试数据']);
        return $this->success($this->logic->generate($params['confirmation']), '测试数据已生成');
    }

    public function cleanup(Request $request)
    {
        $params = $this->validate($request, ['confirmation'=>'required|string|in:清理测试数据']);
        return $this->success($this->logic->cleanup($params['confirmation']), '测试数据已清理');
    }
}

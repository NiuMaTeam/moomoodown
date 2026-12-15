<?php
namespace app\api\notice\controller;
use app\common\BasicController;
use support\Request;
class NoticeController extends BasicController { public function active(Request $request) { return $this->success($this->logic->active()); } }

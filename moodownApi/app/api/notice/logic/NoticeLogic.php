<?php
namespace app\api\notice\logic;
use app\common\BasicLogic;
class NoticeLogic extends BasicLogic { public function active(): array { return $this->service->active(); } }

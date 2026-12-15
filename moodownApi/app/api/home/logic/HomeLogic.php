<?php

namespace app\api\home\logic;

use app\common\BasicLogic;

class HomeLogic extends BasicLogic
{
    /**
     * @return array{banners:list<array>,sections:list<array>}
     */
    public function index(string $position = 'home'): array
    {
        return $this->service->index($position);
    }
}

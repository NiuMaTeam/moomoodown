<?php

namespace app\api\site\logic;

use app\common\BasicLogic;

class SiteLogic extends BasicLogic
{
    /**
     * @return array<string, mixed>
     */
    public function bootstrap(): array
    {
        return $this->service->bootstrap();
    }
}

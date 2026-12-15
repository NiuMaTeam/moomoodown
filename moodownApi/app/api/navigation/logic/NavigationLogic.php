<?php

namespace app\api\navigation\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use support\Request;

class NavigationLogic extends BasicLogic
{
    /**
     * @return array{location:string,items:list<array>}
     */
    public function tree(string $location, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        $isMember = ApiPresenter::isActiveMember($userId);

        return $this->service->tree($location, $userId, $isMember);
    }
}

<?php

namespace app\admin\auth\logic;

use app\common\BasicLogic;
use support\Request;

class AuthLogic extends BasicLogic
{
    public function login(string $username, string $password, Request $request): array
    {
        return $this->service->login($username, $password, $request);
    }

    /**
     * @return array{admin:array}
     */
    public function me(Request $request): array
    {
        return $this->service->me($request);
    }

    public function logout(Request $request): void
    {
        $this->service->logout($request);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,admin:array}
     */
    public function refresh(string $refreshToken, Request $request): array
    {
        return $this->service->refresh($refreshToken, $request);
    }
}

<?php

namespace app\api\auth\logic;

use app\common\BasicLogic;
use support\Request;

class AuthLogic extends BasicLogic
{
    /**
     * @return array{expires_in:int,resend_after:int}
     */
    public function sendEmailCode(string $email, string $purpose, Request $request): array
    {
        return $this->service->sendEmailCode($email, $purpose, $request);
    }

    public function verifyEmailCode(string $email, string $purpose, string $code, Request $request): bool
    {
        return $this->service->verifyEmailCode($email, $purpose, $code, $request);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function register(string $email, string $code, string $password, Request $request): array
    {
        return $this->service->register($email, $code, $password, $request);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function login(string $scene, array $params, Request $request): array
    {
        return $this->service->login($scene, $params, $request);
    }

    /**
     * @return array{user:array}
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
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function refresh(string $refreshToken, Request $request): array
    {
        return $this->service->refresh($refreshToken, $request);
    }
}

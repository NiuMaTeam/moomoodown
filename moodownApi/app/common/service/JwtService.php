<?php

namespace app\common\service;

use app\common\exception\UnauthorizedException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use stdClass;

class JwtService
{
    public function encode(array $payload, int $ttlSeconds): string
    {
        $now = time();
        $payload = array_merge($payload, [
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttlSeconds,
        ]);

        return JWT::encode($payload, $this->secret(), $this->algo());
    }

    public function decode(string $token): stdClass
    {
        try {
            return JWT::decode($token, new Key($this->secret(), $this->algo()));
        } catch (\Throwable $e) {
            throw new UnauthorizedException('Token 无效或已过期');
        }
    }

    protected function secret(): string
    {
        $secret = (string)config('jwt.secret', '');
        if ($secret === '' || $secret === 'moodown-change-me') {
            // 允许开发默认值，但建议生产改掉
            return $secret !== '' ? $secret : 'moodown-change-me';
        }

        return $secret;
    }

    protected function algo(): string
    {
        return (string)config('jwt.algo', 'HS256');
    }
}

<?php

namespace plugin\baiduPan\Auth;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use plugin\baiduPan\Exception\BaiduPanException;

class OAuth
{
    public function __construct(
        protected HttpClient $http,
        protected string $appKey,
        protected string $secretKey,
        protected string $redirectUri
    ) {
    }

    /**
     * 授权码模式授权页 URL
     *
     * @param array{state?:string,display?:string,force_login?:int,qrcode?:int} $options
     */
    public function getAuthorizeUrl(array $options = []): string
    {
        $query = [
            'response_type' => 'code',
            'client_id' => $this->appKey,
            'redirect_uri' => $this->redirectUri,
            'scope' => 'basic,netdisk',
            'display' => $options['display'] ?? 'page',
        ];
        if (!empty($options['state'])) {
            $query['state'] = (string)$options['state'];
        }
        if (isset($options['force_login'])) {
            $query['force_login'] = (int)$options['force_login'];
        }
        if (isset($options['qrcode'])) {
            $query['qrcode'] = (int)$options['qrcode'];
        }

        return 'https://openapi.baidu.com/oauth/2.0/authorize?' . http_build_query($query);
    }

    /**
     * @return array{access_token:string,refresh_token:string,expires_in:int,scope?:string}
     */
    public function exchangeCode(string $code): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $this->appKey,
            'client_secret' => $this->secretKey,
            'redirect_uri' => $this->redirectUri,
        ]);
    }

    /**
     * @return array{access_token:string,refresh_token:string,expires_in:int,scope?:string}
     */
    public function refreshToken(string $refreshToken): array
    {
        return $this->tokenRequest([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $this->appKey,
            'client_secret' => $this->secretKey,
        ]);
    }

    /**
     * @param array<string, string> $query
     * @return array{access_token:string,refresh_token:string,expires_in:int,scope?:string}
     */
    protected function tokenRequest(array $query): array
    {
        try {
            $response = $this->http->get('https://openapi.baidu.com/oauth/2.0/token', [
                'query' => $query,
            ]);
        } catch (GuzzleException $e) {
            throw new BaiduPanException('换取 Token 失败：' . $e->getMessage(), 0, null, $e);
        }

        $body = (string)$response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['access_token'])) {
            $msg = is_array($data)
                ? (string)($data['error_description'] ?? $data['error'] ?? '换取 Token 失败')
                : '换取 Token 失败';
            throw new BaiduPanException($msg, 0, $data);
        }

        return [
            'access_token' => (string)$data['access_token'],
            'refresh_token' => (string)($data['refresh_token'] ?? ''),
            'expires_in' => (int)($data['expires_in'] ?? 2592000),
            'scope' => (string)($data['scope'] ?? ''),
        ];
    }
}

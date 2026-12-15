<?php

namespace plugin\baiduPan;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use plugin\baiduPan\Auth\OAuth;
use plugin\baiduPan\Exception\BaiduPanException;
use plugin\baiduPan\File\FileApi;
use plugin\baiduPan\Upload\Uploader;

/**
 * 百度网盘 OpenXpan 客户端（授权 / 上传 / 文件信息 / 分享凭证）
 */
class Client
{
    protected HttpClient $http;
    protected OAuth $oauth;
    protected Uploader $uploader;
    protected FileApi $files;

    public function __construct(
        protected string $appKey,
        protected string $secretKey,
        protected string $redirectUri,
        protected string $appId = '',
        protected string $signKey = '',
        protected string $shareSecret = '',
        ?HttpClient $http = null
    ) {
        $this->http = $http ?? new HttpClient([
            'timeout' => 120,
            'http_errors' => false,
            'headers' => [
                'User-Agent' => 'pan.baidu.com',
            ],
        ]);
        $this->oauth = new OAuth($this->http, $this->appKey, $this->secretKey, $this->redirectUri);
        $this->uploader = new Uploader($this->http);
        $this->files = new FileApi($this->http);
    }

    public function appId(): string
    {
        return $this->appId;
    }

    public function appKey(): string
    {
        return $this->appKey;
    }

    public function secretKey(): string
    {
        return $this->secretKey;
    }

    public function signKey(): string
    {
        return $this->signKey;
    }

    public function shareSecret(): string
    {
        return $this->shareSecret;
    }

    public function redirectUri(): string
    {
        return $this->redirectUri;
    }

    public function oauth(): OAuth
    {
        return $this->oauth;
    }

    public function uploader(): Uploader
    {
        return $this->uploader;
    }

    public function files(): FileApi
    {
        return $this->files;
    }

    /**
     * @return array<string, mixed>
     */
    public function requestJson(string $method, string $url, array $options = []): array
    {
        try {
            $response = $this->http->request($method, $url, $options);
        } catch (GuzzleException $e) {
            throw new BaiduPanException('百度网盘请求失败：' . $e->getMessage(), 0, null, $e);
        }

        $body = (string)$response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new BaiduPanException('百度网盘返回非 JSON：' . mb_substr($body, 0, 200), $response->getStatusCode());
        }

        if (isset($data['errno']) && (int)$data['errno'] !== 0) {
            $msg = (string)($data['errmsg'] ?? $data['error_description'] ?? $data['error'] ?? '百度网盘接口错误');
            throw new BaiduPanException($msg . ' (errno=' . $data['errno'] . ')', (int)$data['errno'], $data);
        }

        return $data;
    }
}

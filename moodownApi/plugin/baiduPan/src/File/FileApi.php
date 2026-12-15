<?php

namespace plugin\baiduPan\File;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use plugin\baiduPan\Exception\BaiduPanException;

class FileApi
{
    public function __construct(protected HttpClient $http)
    {
    }

    /**
     * 查询文件元信息（含临时 dlink）
     *
     * @param list<int|string> $fsIds
     * @return array<string, mixed>
     */
    public function fileMetas(string $accessToken, array $fsIds, int $dlink = 1): array
    {
        $fsids = json_encode(array_map('intval', array_values($fsIds)), JSON_UNESCAPED_SLASHES);

        return $this->getJson('https://pan.baidu.com/rest/2.0/xpan/multimedia', [
            'method' => 'filemetas',
            'access_token' => $accessToken,
            'fsids' => $fsids,
            'dlink' => $dlink,
        ]);
    }

    /**
     * 列目录
     *
     * @return array{list: list<array<string, mixed>>, errno?: int}
     */
    public function list(string $accessToken, string $dir = '/', int $start = 0, int $limit = 100, string $order = 'name'): array
    {
        return $this->getJson('https://pan.baidu.com/rest/2.0/xpan/file', [
            'method' => 'list',
            'access_token' => $accessToken,
            'dir' => $dir === '' ? '/' : $dir,
            'order' => $order,
            'desc' => 0,
            'start' => max(0, $start),
            'limit' => max(1, min(1000, $limit)),
            'web' => 1,
        ]);
    }

    /**
     * 按关键词搜索
     *
     * @return array{list: list<array<string, mixed>>, errno?: int}
     */
    public function search(
        string $accessToken,
        string $keyword,
        string $dir = '/',
        int $page = 1,
        int $num = 100,
        int $recursion = 1
    ): array {
        $keyword = trim($keyword);
        if ($keyword === '') {
            throw new BaiduPanException('搜索关键词不能为空');
        }

        return $this->getJson('https://pan.baidu.com/rest/2.0/xpan/file', [
            'method' => 'search',
            'access_token' => $accessToken,
            'key' => $keyword,
            'dir' => $dir === '' ? '/' : $dir,
            'page' => max(1, $page),
            'num' => max(1, min(1000, $num)),
            'recursion' => $recursion ? 1 : 0,
            'web' => 1,
        ]);
    }

    /**
     * @return array{total:int,used:int,free?:int}
     */
    public function quota(string $accessToken): array
    {
        $data = $this->getJson('https://pan.baidu.com/api/quota', [
            'access_token' => $accessToken,
            'checkfree' => 1,
            'checkexpire' => 1,
        ]);

        return [
            'total' => (int)($data['total'] ?? 0),
            'used' => (int)($data['used'] ?? 0),
            'free' => isset($data['free']) ? (int)$data['free'] : max(0, (int)($data['total'] ?? 0) - (int)($data['used'] ?? 0)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function userInfo(string $accessToken): array
    {
        return $this->getJson('https://pan.baidu.com/rest/2.0/xpan/nas', [
            'method' => 'uinfo',
            'access_token' => $accessToken,
        ]);
    }

    /**
     * 创建分享链接（需应用具备分享权限）
     *
     * @param list<int|string> $fsIds
     * @return array<string, mixed>
     */
    public function createShare(
        string $accessToken,
        array $fsIds,
        int $period = 0,
        string $password = ''
    ): array {
        $ids = [];
        foreach ($fsIds as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if ($ids === []) {
            throw new BaiduPanException('请选择要分享的文件');
        }

        $pwd = trim($password);
        if ($pwd === '') {
            $pwd = $this->randomSharePassword();
        } elseif (!preg_match('/^[a-zA-Z0-9]{4}$/', $pwd)) {
            throw new BaiduPanException('提取码须为 4 位字母或数字');
        }

        // period: 0 永久；其余为天数（常见 1/7/30）
        $period = max(0, $period);

        return $this->postForm('https://pan.baidu.com/rest/2.0/xpan/share', [
            'method' => 'set',
            'access_token' => $accessToken,
        ], [
            'fid_list' => json_encode($ids, JSON_UNESCAPED_SLASHES),
            'period' => $period,
            'pwd' => $pwd,
            'schannel' => 4,
            'channel_list' => '[]',
        ]);
    }

    protected function randomSharePassword(): string
    {
        $chars = 'abcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 4; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    /**
     * @param array<string, scalar> $query
     * @return array<string, mixed>
     */
    protected function getJson(string $url, array $query): array
    {
        try {
            $response = $this->http->get($url, ['query' => $query]);
        } catch (GuzzleException $e) {
            throw new BaiduPanException('百度网盘请求失败：' . $e->getMessage(), 0, null, $e);
        }

        return $this->decodeResponse((string)$response->getBody());
    }

    /**
     * @param array<string, scalar> $query
     * @param array<string, mixed> $form
     * @return array<string, mixed>
     */
    protected function postForm(string $url, array $query, array $form): array
    {
        try {
            $response = $this->http->post($url, [
                'query' => $query,
                'form_params' => $form,
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new BaiduPanException('百度网盘请求失败：' . $e->getMessage(), 0, null, $e);
        }

        return $this->decodeResponse((string)$response->getBody());
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeResponse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new BaiduPanException('百度网盘返回非 JSON：' . mb_substr($body, 0, 200));
        }
        if (isset($data['errno']) && (int)$data['errno'] !== 0) {
            throw new BaiduPanException(
                (string)($data['errmsg'] ?? '接口错误') . ' (errno=' . $data['errno'] . ')',
                (int)$data['errno'],
                $data
            );
        }

        return $data;
    }
}

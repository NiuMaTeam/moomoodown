<?php

namespace plugin\baiduPan\Upload;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use plugin\baiduPan\Exception\BaiduPanException;

class Uploader
{
    public const CHUNK_SIZE = 4 * 1024 * 1024;

    public function __construct(protected HttpClient $http)
    {
    }

    /**
     * 完整上传本地文件到网盘指定路径
     *
     * @return array{
     *   path: string,
     *   fs_id: int|null,
     *   size: int,
     *   md5: string,
     *   category: int|null,
     *   rapid: bool,
     *   raw: array
     * }
     */
    public function uploadFile(string $accessToken, string $localPath, string $remotePath, int $rtype = 1): array
    {
        if (!is_readable($localPath)) {
            throw new BaiduPanException('本地文件不可读：' . $localPath);
        }

        $size = (int)filesize($localPath);
        $contentMd5 = md5_file($localPath);
        if ($contentMd5 === false) {
            throw new BaiduPanException('计算文件 MD5 失败');
        }

        $blockList = $this->buildBlockList($localPath);
        $sliceMd5 = $this->sliceMd5($localPath);

        $pre = $this->precreate($accessToken, [
            'path' => $remotePath,
            'size' => $size,
            'isdir' => 0,
            'autoinit' => 1,
            'rtype' => $rtype,
            'block_list' => json_encode($blockList, JSON_UNESCAPED_SLASHES),
            'content-md5' => $contentMd5,
            'slice-md5' => $sliceMd5,
        ]);

        $returnType = (int)($pre['return_type'] ?? 1);
        $uploadId = (string)($pre['uploadid'] ?? '');
        $path = (string)($pre['path'] ?? $remotePath);

        // return_type=2 表示秒传成功，无需分片
        if ($returnType === 2) {
            return [
                'path' => $path,
                'fs_id' => isset($pre['fs_id']) ? (int)$pre['fs_id'] : null,
                'size' => $size,
                'md5' => $contentMd5,
                'category' => isset($pre['category']) ? (int)$pre['category'] : null,
                'rapid' => true,
                'raw' => $pre,
            ];
        }

        if ($uploadId === '') {
            throw new BaiduPanException('预上传未返回 uploadid', 0, $pre);
        }

        $needParts = $pre['block_list'] ?? [];
        if (!is_array($needParts) || $needParts === []) {
            $needParts = array_keys($blockList);
        }

        $partMd5List = [];
        foreach ($needParts as $partIndex) {
            $partIndex = (int)$partIndex;
            $partMd5List[$partIndex] = $this->uploadPart(
                $accessToken,
                $localPath,
                $path,
                $uploadId,
                $partIndex
            );
        }

        // create 需要完整 block_list（各分片 md5）
        $createBlocks = $blockList;
        foreach ($partMd5List as $idx => $md5) {
            $createBlocks[$idx] = $md5;
        }

        $created = $this->create($accessToken, [
            'path' => $path,
            'size' => $size,
            'isdir' => 0,
            'rtype' => $rtype,
            'uploadid' => $uploadId,
            'block_list' => json_encode(array_values($createBlocks), JSON_UNESCAPED_SLASHES),
        ]);

        return [
            'path' => (string)($created['path'] ?? $path),
            'fs_id' => isset($created['fs_id']) ? (int)$created['fs_id'] : null,
            'size' => (int)($created['size'] ?? $size),
            'md5' => (string)($created['md5'] ?? $contentMd5),
            'category' => isset($created['category']) ? (int)$created['category'] : null,
            'rapid' => false,
            'raw' => $created,
        ];
    }

    /**
     * @param array<string, mixed> $form
     * @return array<string, mixed>
     */
    public function precreate(string $accessToken, array $form): array
    {
        return $this->postForm(
            'https://pan.baidu.com/rest/2.0/xpan/file',
            ['method' => 'precreate', 'access_token' => $accessToken],
            $form
        );
    }

    /**
     * @param array<string, mixed> $form
     * @return array<string, mixed>
     */
    public function create(string $accessToken, array $form): array
    {
        return $this->postForm(
            'https://pan.baidu.com/rest/2.0/xpan/file',
            ['method' => 'create', 'access_token' => $accessToken],
            $form
        );
    }

    public function uploadPart(
        string $accessToken,
        string $localPath,
        string $remotePath,
        string $uploadId,
        int $partSeq
    ): string {
        $offset = $partSeq * self::CHUNK_SIZE;
        $handle = fopen($localPath, 'rb');
        if ($handle === false) {
            throw new BaiduPanException('无法打开本地文件');
        }
        try {
            if ($offset > 0 && fseek($handle, $offset) !== 0) {
                throw new BaiduPanException('定位分片失败：part=' . $partSeq);
            }
            $chunk = fread($handle, self::CHUNK_SIZE);
            if ($chunk === false || $chunk === '') {
                throw new BaiduPanException('读取分片失败：part=' . $partSeq);
            }
        } finally {
            fclose($handle);
        }

        $url = 'https://d.pcs.baidu.com/rest/2.0/pcs/superfile2?' . http_build_query([
            'method' => 'upload',
            'access_token' => $accessToken,
            'type' => 'tmpfile',
            'path' => $remotePath,
            'uploadid' => $uploadId,
            'partseq' => $partSeq,
        ]);

        try {
            $response = $this->http->post($url, [
                'multipart' => [
                    [
                        'name' => 'file',
                        'contents' => $chunk,
                        'filename' => 'blob',
                    ],
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new BaiduPanException('分片上传失败：' . $e->getMessage(), 0, null, $e);
        }

        $body = (string)$response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['md5'])) {
            throw new BaiduPanException('分片上传返回异常：' . mb_substr($body, 0, 200), 0, $data);
        }

        return (string)$data['md5'];
    }

    /**
     * @return list<string>
     */
    public function buildBlockList(string $localPath): array
    {
        $list = [];
        $handle = fopen($localPath, 'rb');
        if ($handle === false) {
            throw new BaiduPanException('无法打开本地文件');
        }
        try {
            while (!feof($handle)) {
                $chunk = fread($handle, self::CHUNK_SIZE);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $list[] = md5($chunk);
            }
        } finally {
            fclose($handle);
        }

        if ($list === []) {
            $list[] = md5('');
        }

        return $list;
    }

    public function sliceMd5(string $localPath): string
    {
        $handle = fopen($localPath, 'rb');
        if ($handle === false) {
            throw new BaiduPanException('无法打开本地文件');
        }
        try {
            $slice = fread($handle, 256 * 1024);
        } finally {
            fclose($handle);
        }

        return md5($slice === false ? '' : $slice);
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
            throw new BaiduPanException('百度网盘上传接口失败：' . $e->getMessage(), 0, null, $e);
        }

        $body = (string)$response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new BaiduPanException('百度网盘返回非 JSON：' . mb_substr($body, 0, 200));
        }
        if (isset($data['errno']) && (int)$data['errno'] !== 0) {
            throw new BaiduPanException(
                (string)($data['errmsg'] ?? '上传接口错误') . ' (errno=' . $data['errno'] . ')',
                (int)$data['errno'],
                $data
            );
        }

        return $data;
    }
}

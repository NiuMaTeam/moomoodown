<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use Qiniu\Auth;
use Qiniu\Storage\UploadManager;
use Webman\Http\UploadFile;

/**
 * 七牛云对象存储上传
 *
 * .env：QINIU_ACCESS_KEY / QINIU_SECRET_KEY / QINIU_BUCKET / QINIU_DOMAIN
 * 可选：QINIU_PREFIX、QINIU_TOKEN_EXPIRE、QINIU_MAX_UPLOAD_KB、QINIU_ALLOWED_EXT
 */
class QiniuUploadService
{
    protected array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array)config('qiniu', []);
        $this->assertConfigured();
    }

    /**
     * 生成前端直传 uploadToken
     *
     * @return array{token: string, key: string, domain: string, bucket: string, expires: int, url: string}
     */
    public function getUploadToken(?string $key = null, ?int $expires = null, ?string $subdir = null, string $ext = 'bin'): array
    {
        $expires = $expires ?? (int)($this->config['upload_token_expire'] ?? 3600);
        $key = $key ?? $this->buildKey($subdir, $ext);

        $token = $this->auth()->uploadToken(
            (string)$this->config['bucket'],
            $key,
            $expires
        );

        return [
            'token' => $token,
            'key' => $key,
            'domain' => $this->normalizedDomain(),
            'bucket' => (string)$this->config['bucket'],
            'expires' => $expires,
            'url' => $this->getFileUrl($key),
        ];
    }

    /**
     * 服务端上传本地文件
     *
     * @return array{key: string, hash: string, url: string}
     */
    public function upload(string $localPath, ?string $key = null): array
    {
        if (!is_readable($localPath)) {
            throw new BusinessException('上传文件不存在或不可读', 40010);
        }

        $key = $key ?? $this->buildKey(null, $this->guessExtension($localPath));
        $token = $this->auth()->uploadToken((string)$this->config['bucket'], $key);

        [$ret, $err] = (new UploadManager())->putFile($token, $key, $localPath);
        if ($err !== null) {
            throw new BusinessException('七牛上传失败：' . $err->message(), 50010);
        }

        return [
            'key' => $key,
            'hash' => (string)($ret['hash'] ?? ''),
            'url' => $this->getFileUrl($key),
        ];
    }

    /**
     * 接收 Webman 表单上传文件并传到七牛
     *
     * @return array{key: string, hash: string, url: string, original_name: string, extension: string, mime_type: string, file_size: int, width: ?int, height: ?int}
     */
    public function uploadUploadedFile(UploadFile $file, ?string $subdir = null): array
    {
        if (!$file->isValid()) {
            throw new BusinessException('上传文件无效', 40011);
        }

        $ext = strtolower((string)($file->getUploadExtension() ?: 'bin'));
        $this->assertAllowedExtension($ext);
        $this->assertMaxSize((int)$file->getSize());

        $key = $this->buildKey($subdir, $ext);
        $result = $this->upload($file->getPathname(), $key);

        [$width, $height] = $this->readImageSize($file->getPathname(), $ext);

        return array_merge($result, [
            'original_name' => (string)$file->getUploadName(),
            'extension' => $ext,
            'mime_type' => (string)($file->getUploadMimeType() ?: ''),
            'file_size' => (int)$file->getSize(),
            'width' => $width,
            'height' => $height,
        ]);
    }

    public function getFileUrl(string $key): string
    {
        $domain = $this->normalizedDomain();
        $key = ltrim($key, '/');

        return $domain === '' ? $key : $domain . '/' . $key;
    }

    public function buildKey(?string $subdir = null, string $ext = 'bin'): string
    {
        $prefix = trim((string)($this->config['prefix'] ?? 'upload'), '/');
        $prefix = $prefix === '' ? '' : $prefix . '/';
        $subdir = $subdir !== null && $subdir !== '' ? trim($subdir, '/') . '/' : '';
        $ext = ltrim(strtolower($ext), '.');

        return $prefix . $subdir . date('Ymd') . '/' . str_replace('.', '', uniqid('', true)) . '.' . $ext;
    }

    public function assertAllowedExtension(string $ext): void
    {
        $allowed = $this->config['allowed_ext'] ?? [];
        if ($allowed && !in_array(strtolower($ext), $allowed, true)) {
            throw new BusinessException('不支持的文件类型：' . $ext, 40012);
        }
    }

    public function assertMaxSize(int $bytes): void
    {
        $maxKb = (int)($this->config['max_upload_kb'] ?? 0);
        if ($maxKb > 0 && $bytes > $maxKb * 1024) {
            throw new BusinessException('文件大小超过限制', 40013);
        }
    }

    protected function auth(): Auth
    {
        return new Auth(
            (string)$this->config['access_key'],
            (string)$this->config['secret_key']
        );
    }

    protected function assertConfigured(): void
    {
        foreach (['access_key', 'secret_key', 'bucket', 'domain'] as $field) {
            if (empty($this->config[$field])) {
                throw new BusinessException(
                    '七牛云未配置完整，请检查 .env 中 QINIU_ACCESS_KEY / SECRET_KEY / BUCKET / DOMAIN',
                    50011
                );
            }
        }
    }

    protected function normalizedDomain(): string
    {
        $domain = trim((string)$this->config['domain']);
        if ($domain === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $domain)) {
            $domain = 'https://' . $domain;
        }

        return rtrim($domain, '/');
    }

    protected function guessExtension(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return $ext !== '' ? $ext : 'bin';
    }

    /**
     * @return array{0:?int,1:?int}
     */
    protected function readImageSize(string $path, string $ext): array
    {
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return [null, null];
        }
        $info = @getimagesize($path);
        if (!$info) {
            return [null, null];
        }

        return [(int)$info[0], (int)$info[1]];
    }
}

<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use plugin\baiduPan\Client;
use plugin\baiduPan\Exception\BaiduPanException;
use Webman\Http\UploadFile;

/**
 * 平台共用百度网盘上传 / 下载签发
 */
class BaiduPanUploadService
{
    protected array $config;
    protected BaiduPanTokenStore $tokens;
    protected ?Client $client = null;

    public function __construct(?array $config = null, ?BaiduPanTokenStore $tokens = null)
    {
        $this->config = $config ?? (array)config('baidu_pan', []);
        $this->tokens = $tokens ?? new BaiduPanTokenStore();
    }

    public function client(): Client
    {
        if ($this->client) {
            return $this->client;
        }

        $this->assertAppConfigured();

        return $this->client = new Client(
            (string)$this->config['app_key'],
            (string)$this->config['secret_key'],
            (string)$this->config['redirect_uri'],
            (string)($this->config['app_id'] ?? ''),
            (string)($this->config['sign_key'] ?? ''),
            (string)($this->config['share_secret'] ?? ''),
        );
    }

    public function getAuthorizeUrl(?string $state = null): string
    {
        return $this->client()->oauth()->getAuthorizeUrl([
            'state' => $state ?? bin2hex(random_bytes(8)),
            'display' => 'page',
            'force_login' => 0,
        ]);
    }

    /**
     * @return array{bound:bool,baidu_name:string,expires_at:int,bound_at:string,quota?:array}
     */
    public function connectionStatus(bool $withQuota = true): array
    {
        $status = $this->tokens->status();
        $result = [
            'bound' => $status['bound'],
            'baidu_name' => $status['baidu_name'],
            'baidu_uk' => $status['baidu_uk'],
            'expires_at' => $status['expires_at'],
            'bound_at' => $status['bound_at'],
            'configured' => $this->isAppConfigured(),
        ];

        if ($withQuota && $status['bound'] && $this->isAppConfigured()) {
            try {
                $token = $this->getValidAccessToken();
                $result['quota'] = $this->client()->files()->quota($token);
                $uinfo = $this->client()->files()->userInfo($token);
                if (!empty($uinfo['baidu_name'])) {
                    $result['baidu_name'] = (string)$uinfo['baidu_name'];
                }
            } catch (\Throwable) {
                // 状态页容错：配额失败不阻断
            }
        }

        return $result;
    }

    public function handleOAuthCallback(string $code): array
    {
        try {
            $token = $this->client()->oauth()->exchangeCode($code);
        } catch (BaiduPanException $e) {
            throw new BusinessException('百度授权失败：' . $e->getMessage(), 50040);
        }

        $userInfo = null;
        try {
            $userInfo = $this->client()->files()->userInfo($token['access_token']);
        } catch (\Throwable) {
            // 可选
        }

        $this->tokens->saveToken($token, $userInfo);

        return $this->connectionStatus(false);
    }

    public function unbind(): void
    {
        $this->tokens->clear();
    }

    public function getValidAccessToken(): string
    {
        if (!$this->tokens->isBound()) {
            throw new BusinessException('尚未绑定百度网盘，请先在系统设置中授权', 50041);
        }

        $skew = (int)($this->config['refresh_skew_seconds'] ?? 600);
        if ($this->tokens->needsRefresh($skew)) {
            $this->refreshAccessToken();
        }

        $token = $this->tokens->getAccessToken();
        if ($token === '') {
            throw new BusinessException('百度网盘 Access Token 无效，请重新授权', 50042);
        }

        return $token;
    }

    public function refreshAccessToken(): void
    {
        $refresh = $this->tokens->getRefreshToken();
        if ($refresh === '') {
            throw new BusinessException('缺少 Refresh Token，请重新授权百度网盘', 50043);
        }

        try {
            $token = $this->client()->oauth()->refreshToken($refresh);
        } catch (BaiduPanException $e) {
            throw new BusinessException('刷新百度 Token 失败，请重新授权：' . $e->getMessage(), 50044);
        }

        $this->tokens->saveToken($token);
    }

    /**
     * @return array{
     *   key: string,
     *   path: string,
     *   fs_id: int|null,
     *   hash: string,
     *   url: string,
     *   original_name: string,
     *   extension: string,
     *   mime_type: string,
     *   file_size: int,
     *   width: null,
     *   height: null,
     *   metadata: array
     * }
     */
    public function uploadUploadedFile(UploadFile $file, ?string $subdir = null): array
    {
        if (!$file->isValid()) {
            throw new BusinessException('上传文件无效', 40011);
        }

        $ext = strtolower((string)($file->getUploadExtension() ?: 'bin'));
        $this->assertAllowedExtension($ext);
        $this->assertMaxSize((int)$file->getSize());

        $remotePath = $this->buildRemotePath($subdir, $ext, (string)$file->getUploadName());
        $accessToken = $this->getValidAccessToken();

        try {
            $uploaded = $this->client()->uploader()->uploadFile(
                $accessToken,
                $file->getPathname(),
                $remotePath,
                1
            );
        } catch (BaiduPanException $e) {
            throw new BusinessException('百度网盘上传失败：' . $e->getMessage(), 50045);
        }

        $path = (string)$uploaded['path'];

        return [
            'key' => $path,
            'path' => $path,
            'fs_id' => $uploaded['fs_id'],
            'hash' => (string)$uploaded['md5'],
            'url' => '',
            'original_name' => (string)$file->getUploadName(),
            'extension' => $ext,
            'mime_type' => (string)($file->getUploadMimeType() ?: ''),
            'file_size' => (int)($uploaded['size'] ?? $file->getSize()),
            'width' => null,
            'height' => null,
            'metadata' => [
                'fs_id' => $uploaded['fs_id'],
                'md5' => $uploaded['md5'],
                'category' => $uploaded['category'],
                'rapid' => $uploaded['rapid'],
                'app_folder' => (string)($this->config['app_folder'] ?? ''),
            ],
        ];
    }

    /**
     * 签发临时下载地址（dlink）
     */
    public function getDownloadUrl(int $fsId): string
    {
        if ($fsId <= 0) {
            throw new BusinessException('无效的网盘文件 ID', 40046);
        }

        $accessToken = $this->getValidAccessToken();
        try {
            $meta = $this->client()->files()->fileMetas($accessToken, [$fsId], 1);
        } catch (BaiduPanException $e) {
            throw new BusinessException('获取下载地址失败：' . $e->getMessage(), 50046);
        }

        $list = $meta['list'] ?? [];
        $first = is_array($list) ? ($list[0] ?? null) : null;
        $dlink = is_array($first) ? (string)($first['dlink'] ?? '') : '';
        if ($dlink === '') {
            throw new BusinessException('网盘未返回下载地址', 50047);
        }

        // dlink 需附带 access_token 才能下载
        $sep = str_contains($dlink, '?') ? '&' : '?';

        return $dlink . $sep . 'access_token=' . urlencode($accessToken);
    }

    /**
     * 为网盘文件创建对外分享链接（非临时 dlink）
     *
     * @return array{provider:string,url:string,access_code:string,period:int,share_id:?string,expired_at:?string,raw:array}
     */
    public function createShareLink(int $fsId, int $period = 0, string $password = ''): array
    {
        if ($fsId <= 0) {
            throw new BusinessException('无效的网盘文件 ID', 40046);
        }

        $accessToken = $this->getValidAccessToken();
        try {
            $raw = $this->client()->files()->createShare($accessToken, [$fsId], $period, $password);
        } catch (BaiduPanException $e) {
            throw new BusinessException('创建百度分享失败：' . $e->getMessage(), 50049);
        }

        $url = (string)($raw['link'] ?? $raw['shorturl'] ?? '');
        if ($url === '') {
            throw new BusinessException('网盘未返回分享链接', 50050);
        }

        $pwd = (string)($raw['pwd'] ?? $password);
        $shareId = isset($raw['shareid']) ? (string)$raw['shareid'] : (isset($raw['share_id']) ? (string)$raw['share_id'] : null);

        $expiredAt = null;
        if ($period > 0) {
            $expiredAt = date('Y-m-d H:i:s', time() + $period * 86400);
        } elseif (!empty($raw['expiretime']) || !empty($raw['expiredType'])) {
            $expireTs = (int)($raw['expiretime'] ?? 0);
            if ($expireTs > 0) {
                $expiredAt = date('Y-m-d H:i:s', $expireTs);
            }
        }

        return [
            'provider' => 'baidu',
            'url' => $url,
            'access_code' => $pwd,
            'period' => $period,
            'share_id' => $shareId,
            'expired_at' => $expiredAt,
            'raw' => $raw,
        ];
    }

    /**
     * 应用目录根路径，如 /apps/moodown
     */
    public function appRootDir(): string
    {
        $appFolder = trim((string)($this->config['app_folder'] ?? 'moodown'), '/');

        return '/apps/' . ($appFolder !== '' ? $appFolder : 'moodown');
    }

    /**
     * 浏览 / 搜索网盘文件
     *
     * @return array{dir:string,root_dir:string,keyword:string,items:list<array<string,mixed>>,has_more:bool}
     */
    public function browse(?string $dir = null, ?string $keyword = null, int $start = 0, int $limit = 100): array
    {
        $root = $this->appRootDir();
        $dir = $this->normalizeBrowseDir($dir ?: $root, $root);
        $keyword = trim((string)$keyword);
        $limit = max(1, min(200, $limit));
        $start = max(0, $start);
        $accessToken = $this->getValidAccessToken();

        try {
            if ($keyword !== '') {
                $page = intdiv($start, $limit) + 1;
                $raw = $this->client()->files()->search($accessToken, $keyword, $dir, $page, $limit, 1);
            } else {
                $raw = $this->client()->files()->list($accessToken, $dir, $start, $limit, 'name');
            }
        } catch (BaiduPanException $e) {
            // errno=-9：路径不存在。常见原因是 BAIDU_PAN_APP_FOLDER 与开放平台「应用名称」不一致
            if ($e->getErrno() === -9 && $keyword === '' && $dir === $root) {
                try {
                    $apps = $this->client()->files()->list($accessToken, '/apps', 0, 100, 'name');
                    $names = [];
                    foreach (($apps['list'] ?? []) as $row) {
                        if (is_array($row) && (int)($row['isdir'] ?? 0) === 1) {
                            $names[] = (string)($row['server_filename'] ?? '');
                        }
                    }
                    $hint = $names !== []
                        ? ('当前网盘 /apps 下有：' . implode('、', array_filter($names)) . '。请把 .env 的 BAIDU_PAN_APP_FOLDER 改成对应目录名后重启 API')
                        : '请确认已授权网盘，且 .env 的 BAIDU_PAN_APP_FOLDER 与开放平台应用名称一致（实际目录为 /apps/{应用名}）';
                    throw new BusinessException('应用目录不存在（' . $root . '）。' . $hint, 50049);
                } catch (BusinessException $be) {
                    throw $be;
                } catch (\Throwable) {
                    // fall through
                }
            }
            throw new BusinessException('读取网盘目录失败：' . $e->getMessage(), 50049);
        }

        $list = is_array($raw['list'] ?? null) ? $raw['list'] : [];
        $items = [];
        foreach ($list as $row) {
            if (!is_array($row)) {
                continue;
            }
            $items[] = $this->formatPanEntry($row);
        }

        return [
            'dir' => $dir,
            'root_dir' => $root,
            'keyword' => $keyword,
            'items' => $items,
            'has_more' => count($list) >= $limit,
        ];
    }

    /**
     * 将网盘已有文件登记到本地 files 表（按 fs_id 去重）
     *
     * @return array{
     *   path: string,
     *   fs_id: int,
     *   hash: string,
     *   url: string,
     *   original_name: string,
     *   extension: string,
     *   mime_type: string,
     *   file_size: int,
     *   metadata: array
     * }
     */
    public function resolveRemoteFile(int $fsId): array
    {
        if ($fsId <= 0) {
            throw new BusinessException('无效的网盘文件 ID', 40046);
        }

        $accessToken = $this->getValidAccessToken();
        try {
            $meta = $this->client()->files()->fileMetas($accessToken, [$fsId], 0);
        } catch (BaiduPanException $e) {
            throw new BusinessException('读取网盘文件失败：' . $e->getMessage(), 50050);
        }

        $list = $meta['list'] ?? [];
        $first = is_array($list) ? ($list[0] ?? null) : null;
        if (!is_array($first)) {
            throw new BusinessException('网盘文件不存在', 40450);
        }
        if ((int)($first['isdir'] ?? 0) === 1) {
            throw new BusinessException('不能导入文件夹，请选择文件', 40051);
        }

        $path = (string)($first['path'] ?? '');
        $name = (string)($first['server_filename'] ?? ($first['filename'] ?? basename($path)));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: 'bin');
        $this->assertAllowedExtension($ext);
        $size = (int)($first['size'] ?? 0);
        $this->assertMaxSize($size);

        return [
            'path' => $path,
            'fs_id' => (int)($first['fs_id'] ?? $fsId),
            'hash' => (string)($first['md5'] ?? ''),
            'url' => '',
            'original_name' => $name,
            'extension' => $ext,
            'mime_type' => '',
            'file_size' => $size,
            'metadata' => [
                'fs_id' => (int)($first['fs_id'] ?? $fsId),
                'md5' => (string)($first['md5'] ?? ''),
                'category' => isset($first['category']) ? (int)$first['category'] : null,
                'imported' => true,
                'app_folder' => (string)($this->config['app_folder'] ?? ''),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    protected function formatPanEntry(array $row): array
    {
        $isDir = (int)($row['isdir'] ?? 0) === 1;
        $name = (string)($row['server_filename'] ?? ($row['filename'] ?? ''));
        $path = (string)($row['path'] ?? '');
        $size = (int)($row['size'] ?? 0);
        $ext = $isDir ? '' : strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: '');

        return [
            'fs_id' => (int)($row['fs_id'] ?? 0),
            'name' => $name,
            'path' => $path,
            'isdir' => $isDir,
            'size' => $size,
            'size_text' => $isDir ? '—' : $this->formatBytes($size),
            'extension' => $ext,
            'category' => isset($row['category']) ? (int)$row['category'] : null,
            'mtime' => (int)($row['server_mtime'] ?? ($row['mtime'] ?? 0)),
        ];
    }

    protected function normalizeBrowseDir(string $dir, string $root): string
    {
        $dir = '/' . trim(str_replace('\\', '/', $dir), '/');
        if ($dir === '/') {
            return $root;
        }
        // 限制在应用目录内，避免扫全盘
        if ($dir !== $root && !str_starts_with($dir . '/', $root . '/')) {
            return $root;
        }

        return $dir;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 2) . ' MB';
        }

        return round($bytes / 1073741824, 2) . ' GB';
    }

    public function buildRemotePath(?string $subdir, string $ext, string $originalName = ''): string
    {
        $appFolder = trim((string)($this->config['app_folder'] ?? 'moodown'), '/');
        $prefix = trim((string)($this->config['path_prefix'] ?? 'resource'), '/');
        $subdir = $subdir !== null && $subdir !== '' ? trim($subdir, '/') . '/' : '';
        $ext = ltrim(strtolower($ext), '.');
        $safeBase = preg_replace('/[^a-zA-Z0-9_\-\x{4e00}-\x{9fa5}]/u', '_', pathinfo($originalName, PATHINFO_FILENAME) ?: 'file');
        $safeBase = mb_substr((string)$safeBase, 0, 40) ?: 'file';
        $name = $safeBase . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        return '/apps/' . $appFolder . '/' . ($prefix !== '' ? $prefix . '/' : '') . $subdir . date('Ymd') . '/' . $name;
    }

    public function assertAllowedExtension(string $ext): void
    {
        $allowed = $this->config['allowed_ext'] ?? [];
        if ($allowed && !in_array(strtolower($ext), $allowed, true)) {
            throw new BusinessException('网盘不支持的文件类型：' . $ext, 40012);
        }
    }

    public function assertMaxSize(int $bytes): void
    {
        $maxKb = (int)($this->config['max_upload_kb'] ?? 0);
        if ($maxKb > 0 && $bytes > $maxKb * 1024) {
            throw new BusinessException('文件大小超过网盘上传限制', 40013);
        }
    }

    public function isAppConfigured(): bool
    {
        return (string)($this->config['app_key'] ?? '') !== ''
            && (string)($this->config['secret_key'] ?? '') !== ''
            && (string)($this->config['redirect_uri'] ?? '') !== '';
    }

    protected function assertAppConfigured(): void
    {
        if (!$this->isAppConfigured()) {
            throw new BusinessException(
                '百度网盘应用未配置，请在 .env 填写 BAIDU_PAN_APP_KEY / SECRET_KEY / REDIRECT_URI',
                50048
            );
        }
    }
}

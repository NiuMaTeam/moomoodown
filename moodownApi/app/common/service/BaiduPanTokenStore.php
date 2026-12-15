<?php

namespace app\common\service;

use app\common\model\Config;
use app\common\model\ConfigGroup;

/**
 * 平台百度网盘 OAuth Token 持久化（mo_config / group=baidu_pan）
 */
class BaiduPanTokenStore
{
    public const GROUP = 'baidu_pan';

    public const KEY_ACCESS = 'baidu_pan.access_token';
    public const KEY_REFRESH = 'baidu_pan.refresh_token';
    public const KEY_EXPIRES_AT = 'baidu_pan.expires_at';
    public const KEY_BOUND_AT = 'baidu_pan.bound_at';
    public const KEY_BAIDU_NAME = 'baidu_pan.baidu_name';
    public const KEY_BAIDU_UK = 'baidu_pan.baidu_uk';

    public function isBound(): bool
    {
        return $this->getAccessToken() !== '' && $this->getRefreshToken() !== '';
    }

    public function getAccessToken(): string
    {
        return trim((string)$this->read(self::KEY_ACCESS, ''));
    }

    public function getRefreshToken(): string
    {
        return trim((string)$this->read(self::KEY_REFRESH, ''));
    }

    public function getExpiresAt(): int
    {
        return (int)$this->read(self::KEY_EXPIRES_AT, 0);
    }

    /**
     * @return array{
     *   bound: bool,
     *   access_token: string,
     *   refresh_token: string,
     *   expires_at: int,
     *   bound_at: string,
     *   baidu_name: string,
     *   baidu_uk: string
     * }
     */
    public function status(): array
    {
        return [
            'bound' => $this->isBound(),
            'access_token' => $this->getAccessToken() !== '' ? '***' : '',
            'refresh_token' => $this->getRefreshToken() !== '' ? '***' : '',
            'expires_at' => $this->getExpiresAt(),
            'bound_at' => (string)$this->read(self::KEY_BOUND_AT, ''),
            'baidu_name' => (string)$this->read(self::KEY_BAIDU_NAME, ''),
            'baidu_uk' => (string)$this->read(self::KEY_BAIDU_UK, ''),
        ];
    }

    /**
     * @param array{access_token:string,refresh_token?:string,expires_in?:int} $token
     */
    public function saveToken(array $token, ?array $userInfo = null): void
    {
        $this->ensureGroup();

        $expiresIn = (int)($token['expires_in'] ?? 2592000);
        $expiresAt = time() + max(60, $expiresIn);

        $this->upsert(self::KEY_ACCESS, (string)$token['access_token'], 'string', 'Access Token');
        if (!empty($token['refresh_token'])) {
            $this->upsert(self::KEY_REFRESH, (string)$token['refresh_token'], 'string', 'Refresh Token');
        }
        $this->upsert(self::KEY_EXPIRES_AT, (string)$expiresAt, 'integer', 'Token 过期时间戳');
        $this->upsert(self::KEY_BOUND_AT, date('Y-m-d H:i:s'), 'string', '绑定时间');

        if ($userInfo) {
            if (isset($userInfo['baidu_name'])) {
                $this->upsert(self::KEY_BAIDU_NAME, (string)$userInfo['baidu_name'], 'string', '百度昵称');
            }
            if (isset($userInfo['uk'])) {
                $this->upsert(self::KEY_BAIDU_UK, (string)$userInfo['uk'], 'string', '百度 UK');
            }
        }
    }

    public function clear(): void
    {
        Config::query()->where('group', self::GROUP)->delete();
    }

    public function needsRefresh(int $skewSeconds = 600): bool
    {
        if (!$this->isBound()) {
            return false;
        }
        $expiresAt = $this->getExpiresAt();
        if ($expiresAt <= 0) {
            return true;
        }

        return $expiresAt <= (time() + $skewSeconds);
    }

    protected function ensureGroup(): void
    {
        if (ConfigGroup::query()->where('code', self::GROUP)->exists()) {
            return;
        }

        ConfigGroup::query()->create([
            'code' => self::GROUP,
            'name' => '百度网盘',
            'icon' => 'mdi-cloud-outline',
            'description' => '平台百度网盘 OAuth 凭证（由系统自动维护，勿手工改 Token）',
            'status' => 1,
            'sort' => 90,
        ]);
    }

    protected function read(string $key, mixed $default = null): mixed
    {
        /** @var Config|null $row */
        $row = Config::query()->where('key', $key)->first();
        if (!$row) {
            return $default;
        }

        return match ((string)$row->type) {
            'integer' => (int)$row->value,
            'boolean' => in_array((string)$row->value, ['1', 'true', 'yes', 'on'], true),
            'json', 'array' => json_decode((string)$row->value, true),
            default => $row->value,
        };
    }

    protected function upsert(string $key, string $value, string $type, string $name): void
    {
        /** @var Config|null $row */
        $row = Config::query()->where('key', $key)->first();
        if ($row) {
            $row->value = $value;
            $row->type = $type;
            $row->status = 1;
            $row->autoload = 0; // Token 不进全局缓存
            $row->save();
            return;
        }

        Config::query()->create([
            'group' => self::GROUP,
            'key' => $key,
            'value' => $value,
            'type' => $type,
            'name' => $name,
            'description' => '系统自动写入，请勿在设置页随意修改',
            'is_public' => 0,
            'autoload' => 0,
            'status' => 1,
            'sort' => 0,
        ]);
    }
}

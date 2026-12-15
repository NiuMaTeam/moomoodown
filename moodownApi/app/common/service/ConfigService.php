<?php

namespace app\common\service;

use app\common\model\Config;

class ConfigService
{
    /** @var array<string, mixed>|null */
    protected static ?array $cache = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function getString(string $key, string $default = ''): string
    {
        return (string)$this->get($key, $default);
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int)$this->get($key, $default);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        return in_array((string)$value, ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        // Webman worker 是常驻进程。静态缓存只能被处理“保存配置”请求的
        // 那一个 worker 清理，其他 API worker 会一直读取旧配置。
        // 配置表数据量很小，这里按请求读取数据库，确保后台开关即时生效。
        $rows = Config::query()
            ->where('status', 1)
            ->where('autoload', 1)
            ->get(['key', 'value', 'type']);

        $data = [];
        foreach ($rows as $row) {
            $data[$row->key] = $this->castValue($row->value, (string)$row->type);
        }

        return self::$cache = $data;
    }

    public function refresh(): void
    {
        self::$cache = null;
        self::$publicCache = null;
        $this->all();
    }

    /** @var array<string, mixed>|null */
    protected static ?array $publicCache = null;

    /**
     * 仅 is_public=1 的配置（C 端可读）
     *
     * @return array<string, mixed>
     */
    public function publicAll(): array
    {
        // 同 all()：避免前台公开配置在不同 worker 中长期不一致。
        $rows = Config::query()
            ->where('status', 1)
            ->where('is_public', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['key', 'value', 'type', 'group']);

        $data = [];
        foreach ($rows as $row) {
            $data[$row->key] = $this->castValue($row->value, (string)$row->type);
        }

        return self::$publicCache = $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function publicGroup(string $group): array
    {
        $group = trim($group);
        $all = $this->publicAll();
        $prefix = $group . '.';
        $out = [];
        foreach ($all as $key => $value) {
            if (str_starts_with($key, $prefix) || $key === $group) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    protected function castValue(?string $value, string $type): mixed
    {
        return match ($type) {
            'integer' => (int)$value,
            'decimal' => (float)$value,
            'boolean' => in_array((string)$value, ['1', 'true', 'yes', 'on'], true),
            'json', 'array' => json_decode((string)$value, true),
            default => $value,
        };
    }
}

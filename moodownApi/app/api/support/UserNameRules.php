<?php

namespace app\api\support;

use app\common\exception\BusinessException;
use app\common\model\User;

/**
 * 用户展示名（昵称）校验：唯一、支持中文、禁止表情与特殊符号。
 */
class UserNameRules
{
    public const MIN_LENGTH = 2;
    public const MAX_LENGTH = 20;

    /** @var list<string> */
    protected const RESERVED = [
        'admin', 'administrator', 'root', 'system', 'null', 'undefined',
        'moodown', 'moo', 'official', 'support', 'service',
        '管理员', '官方', '系统', '客服',
    ];

    /**
     * 允许：中文、字母、数字、下划线；禁止空格、表情、标点等特殊符号。
     */
    public static function normalize(string $name): string
    {
        return trim(preg_replace('/\s+/u', '', $name) ?? '');
    }

    public static function assertFormat(string $name): string
    {
        $name = self::normalize($name);
        if ($name === '') {
            throw new BusinessException('用户名不能为空', 42201);
        }

        $len = mb_strlen($name);
        if ($len < self::MIN_LENGTH || $len > self::MAX_LENGTH) {
            throw new BusinessException(
                sprintf('用户名长度为 %d–%d 个字符', self::MIN_LENGTH, self::MAX_LENGTH),
                42201
            );
        }

        if (preg_match('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', $name)) {
            throw new BusinessException('用户名不能包含表情符号', 42201);
        }

        // 仅中文汉字、英文字母、数字、下划线
        if (!preg_match('/^[\p{Han}a-zA-Z0-9_]+$/u', $name)) {
            throw new BusinessException('用户名仅支持中文、字母、数字和下划线', 42201);
        }

        if (preg_match('/^_+$/', $name) || str_starts_with($name, '_') || str_ends_with($name, '_')) {
            throw new BusinessException('用户名不能以下划线开头或结尾', 42201);
        }

        $lower = mb_strtolower($name);
        foreach (self::RESERVED as $word) {
            if ($lower === mb_strtolower($word)) {
                throw new BusinessException('该用户名不可用', 42201);
            }
        }

        return $name;
    }

    public static function assertUniqueNickname(string $name, ?int $exceptUserId = null): void
    {
        $query = User::withTrashed()->where('nickname', $name);
        if ($exceptUserId !== null && $exceptUserId > 0) {
            $query->where('id', '!=', $exceptUserId);
        }
        if ($query->exists()) {
            throw new BusinessException('该用户名已被占用', 42201);
        }
    }

    /**
     * 注册等场景：不合规则回退默认名，并保证 nickname 全局唯一。
     */
    public static function uniqueNicknameForCreate(string $name, string $fallback = 'MOO用户'): string
    {
        try {
            $base = self::assertFormat($name);
        } catch (BusinessException) {
            $base = $fallback;
        }

        $candidate = $base;
        $i = 0;
        while (User::withTrashed()->where('nickname', $candidate)->exists()) {
            $i++;
            if ($i > 50) {
                return '用户' . bin2hex(random_bytes(3));
            }
            $suffix = (string)$i;
            $maxBase = self::MAX_LENGTH - mb_strlen($suffix);
            $candidate = mb_substr($base, 0, max(1, $maxBase)) . $suffix;
        }

        return $candidate;
    }
}

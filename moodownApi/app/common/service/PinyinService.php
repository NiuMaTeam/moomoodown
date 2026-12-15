<?php

namespace app\common\service;

use Overtrue\Pinyin\Pinyin;
use Throwable;

/**
 * 昵称拼音索引：把中文昵称转成「全拼 + 首字母」，供 @提及 之类的模糊搜索使用。
 *
 * 例：默笙 -> mo-sheng / ms；MoO用户 -> moo-yong-hu / myh
 */
class PinyinService
{
    private const TONE_MAP = [
        'ā' => 'a', 'á' => 'a', 'ǎ' => 'a', 'à' => 'a',
        'ē' => 'e', 'é' => 'e', 'ě' => 'e', 'è' => 'e',
        'ī' => 'i', 'í' => 'i', 'ǐ' => 'i', 'ì' => 'i',
        'ō' => 'o', 'ó' => 'o', 'ǒ' => 'o', 'ò' => 'o',
        'ū' => 'u', 'ú' => 'u', 'ǔ' => 'u', 'ù' => 'u',
        'ǖ' => 'v', 'ǘ' => 'v', 'ǚ' => 'v', 'ǜ' => 'v', 'ü' => 'v',
        'ń' => 'n', 'ň' => 'n', 'ǹ' => 'n', 'ḿ' => 'm',
    ];

    /**
     * @return array{0:string,1:string} [全拼, 首字母]
     */
    public static function index(string $text): array
    {
        $text = trim($text);
        if ($text === '') return ['', ''];

        try {
            $syllables = Pinyin::sentence($text)->all();
        } catch (Throwable $e) {
            // 拼音库异常时退化为原文小写，搜索仍能匹配昵称本身
            $syllables = [$text];
        }

        $full = '';
        $abbr = '';
        foreach ($syllables as $syllable) {
            $plain = self::plain((string)$syllable);
            if ($plain === '') continue;
            $full .= $plain;
            $abbr .= substr($plain, 0, 1);
        }

        return [mb_substr($full, 0, 191), mb_substr($abbr, 0, 64)];
    }

    /** 去声调、去符号、转小写 */
    private static function plain(string $value): string
    {
        $value = strtr(mb_strtolower($value), self::TONE_MAP);
        return (string)preg_replace('/[^a-z0-9]+/u', '', $value);
    }

    /** 写入模型的拼音索引字段（昵称变更时调用） */
    public static function applyTo(object $model, string $nickname): void
    {
        [$full, $abbr] = self::index($nickname);
        $model->pinyin = $full;
        $model->pinyin_abbr = $abbr;
    }
}

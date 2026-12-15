<?php

namespace app\common\service;

/**
 * 从整本 / 多章小说 TXT 正文中按常见标题规则切分章节。
 */
class NovelTxtChapterSplitter
{
    /** 单文件最大处理体积（字节） */
    private const MAX_BYTES = 40 * 1024 * 1024;

    /** 至少拆出这么多章才认为是「整本拆章」成功 */
    private const MIN_SPLIT_CHAPTERS = 2;

    /**
     * @return list<array{title:string,content:string,start:int,end:int}>
     */
    public function split(string $raw): array
    {
        $text = $this->normalizeText($raw);
        if ($text === '') {
            return [];
        }

        $matches = $this->findHeadings($text);
        if (count($matches) < self::MIN_SPLIT_CHAPTERS) {
            return [[
                'title' => '正文',
                'content' => $text,
                'start' => 0,
                'end' => mb_strlen($text),
            ]];
        }

        $chapters = [];
        $count = count($matches);
        for ($i = 0; $i < $count; $i++) {
            $start = $matches[$i]['pos'];
            $end = $i + 1 < $count ? $matches[$i + 1]['pos'] : mb_strlen($text);
            $chunk = trim(mb_substr($text, $start, $end - $start));
            if ($chunk === '') {
                continue;
            }
            $chapters[] = [
                'title' => $this->clampTitle($matches[$i]['title']),
                'content' => $chunk,
                'start' => $start,
                'end' => $end,
            ];
        }

        // 标题前若有较长前言，补为「序章」
        $prefaceEnd = $matches[0]['pos'];
        if ($prefaceEnd > 80) {
            $preface = trim(mb_substr($text, 0, $prefaceEnd));
            if (mb_strlen($preface) >= 40) {
                array_unshift($chapters, [
                    'title' => '序章',
                    'content' => $preface,
                    'start' => 0,
                    'end' => $prefaceEnd,
                ]);
            }
        }

        return $chapters;
    }

    public function canSplitAsBook(string $raw): bool
    {
        $text = $this->normalizeText($raw);
        return count($this->findHeadings($text)) >= self::MIN_SPLIT_CHAPTERS;
    }

    public function maxBytes(): int
    {
        return self::MAX_BYTES;
    }

    protected function normalizeText(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        if (!mb_check_encoding($raw, 'UTF-8')) {
            $converted = @mb_convert_encoding($raw, 'UTF-8', 'GB18030,GBK,GB2312,BIG5,UTF-8');
            if (is_string($converted) && $converted !== '') {
                $raw = $converted;
            }
        }

        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $raw = preg_replace("/[^\P{C}\n\t]/u", '', $raw) ?? $raw;

        return trim($raw);
    }

    /**
     * 按行扫描章标题，避免 UTF-8 字节偏移问题。
     *
     * @return list<array{pos:int,title:string}>
     */
    protected function findHeadings(string $text): array
    {
        $pattern = '/^[\s　]*('
            . '第[0-9０-９一二三四五六七八九十百千万零〇两]+[章节回卷集部篇话][^\n]{0,40}'
            . '|序章[^\n]{0,40}'
            . '|楔子[^\n]{0,40}'
            . '|引子[^\n]{0,40}'
            . '|序言[^\n]{0,40}'
            . '|前言[^\n]{0,40}'
            . '|尾声[^\n]{0,40}'
            . '|终章[^\n]{0,40}'
            . '|番外[^\n]{0,40}'
            . '|Chapter\s+[0-9]+[^\n]{0,40}'
            . '|CHAPTER\s+[0-9]+[^\n]{0,40}'
            . ')$/u';

        $lines = explode("\n", $text);
        $result = [];
        $pos = 0;
        $lastPos = -1;

        foreach ($lines as $index => $line) {
            $lineLen = mb_strlen($line);
            if (preg_match($pattern, $line, $m)) {
                $title = trim(preg_replace('/\s+/u', ' ', $m[1]) ?? $m[1]);
                if ($title !== '' && mb_strlen($title) <= 60 && $pos !== $lastPos) {
                    $result[] = ['pos' => $pos, 'title' => $title];
                    $lastPos = $pos;
                }
            }
            $pos += $lineLen + ($index < count($lines) - 1 ? 1 : 0);
        }

        return $result;
    }

    protected function clampTitle(string $title): string
    {
        $title = trim($title);
        return mb_substr($title !== '' ? $title : '未命名章节', 0, 200);
    }
}

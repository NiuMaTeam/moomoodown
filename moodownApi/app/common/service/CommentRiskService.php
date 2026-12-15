<?php

namespace app\common\service;

/**
 * 评论风控：根据配置检查内容，决定初始状态或拦截。
 */
class CommentRiskService
{
    public function __construct(
        protected ConfigService $configService = new ConfigService()
    ) {
    }

    /**
     * @return array{
     *   allowed: bool,
     *   status: int,
     *   reason: string|null,
     *   hits: list<string>
     * }
     */
    public function evaluate(string $content, ?int $userId = null): array
    {
        if (!$this->configService->getBool('comment.enabled', true)) {
            return $this->result(false, 2, '评论功能已关闭');
        }

        $content = trim($content);
        $minLen = max(0, $this->configService->getInt('comment.min_length', 2));
        $maxLen = max(1, $this->configService->getInt('comment.max_length', 1000));
        $len = mb_strlen($content);

        if ($len < $minLen) {
            return $this->result(false, 2, "评论至少 {$minLen} 个字");
        }
        if ($len > $maxLen) {
            return $this->result(false, 2, "评论不能超过 {$maxLen} 个字");
        }

        if ($this->configService->getBool('comment.block_links', false)
            && preg_match('/https?:\/\/|www\./i', $content)
        ) {
            return $this->result(false, 2, '评论不允许包含链接');
        }

        $hits = $this->matchSensitiveWords($content);
        $requireReview = $this->configService->getBool('comment.require_review', true);
        $defaultStatus = $requireReview ? 0 : 1;

        if ($hits !== []) {
            $action = strtolower($this->configService->getString('comment.sensitive_action', 'pending'));
            return match ($action) {
                'block' => $this->result(false, 3, '评论包含敏感内容', $hits),
                'reject' => $this->result(true, 3, '命中敏感词，已标为违规', $hits),
                default => $this->result(true, 0, '命中敏感词，进入待审', $hits),
            };
        }

        return $this->result(true, $defaultStatus, null);
    }

    /**
     * @return list<string>
     */
    public function sensitiveWords(): array
    {
        $raw = (string)$this->configService->get('comment.sensitive_words', '');
        if ($raw === '') {
            return [];
        }
        $lines = preg_split('/[\r\n,，]+/u', $raw) ?: [];
        $words = [];
        foreach ($lines as $word) {
            $word = trim((string)$word);
            if ($word === '') {
                continue;
            }
            $words[mb_strtolower($word)] = $word;
        }
        return array_values($words);
    }

    /**
     * @return list<string>
     */
    public function matchSensitiveWords(string $content): array
    {
        $hits = [];
        $lower = mb_strtolower($content);
        foreach ($this->sensitiveWords() as $word) {
            if (mb_stripos($lower, mb_strtolower($word)) !== false) {
                $hits[] = $word;
            }
        }
        return array_values(array_unique($hits));
    }

    /**
     * 命中敏感词统一替换为 ***（长词优先，忽略大小写）。
     *
     * @return array{content:string,hits:list<string>,masked:bool}
     */
    public function maskSensitiveWords(string $content): array
    {
        $words = $this->sensitiveWords();
        if ($words === [] || $content === '') {
            return ['content' => $content, 'hits' => [], 'masked' => false];
        }

        // 长词优先，避免「加微信abc」被短词拆开打码
        usort($words, static fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $pattern = '/(' . implode('|', array_map(static fn ($w) => preg_quote($w, '/'), $words)) . ')/iu';

        $hits = [];
        $masked = preg_replace_callback($pattern, static function (array $m) use (&$hits) {
            $hits[] = $m[1];
            return '***';
        }, $content);

        return [
            'content' => $masked ?? $content,
            'hits' => array_values(array_unique($hits)),
            'masked' => $masked !== null && $masked !== $content,
        ];
    }

    public function minIntervalSeconds(): int
    {
        return max(0, $this->configService->getInt('comment.min_interval_seconds', 30));
    }

    /**
     * @param list<string> $hits
     * @return array{allowed:bool,status:int,reason:?string,hits:list<string>}
     */
    protected function result(bool $allowed, int $status, ?string $reason, array $hits = []): array
    {
        return [
            'allowed' => $allowed,
            'status' => $status,
            'reason' => $reason,
            'hits' => $hits,
        ];
    }
}

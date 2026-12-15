<?php

namespace app\admin\comment\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Comment;
use app\common\model\ResourceStatistic;
use app\common\service\CommentRiskService;
use app\common\service\ConfigService;

class CommentService extends BasicService
{
    private const STATUS_LABELS = [
        0 => '待审核',
        1 => '正常',
        2 => '隐藏',
        3 => '违规',
    ];

    public function __construct(
        protected CommentRiskService $riskService = new CommentRiskService(),
        protected ConfigService $configService = new ConfigService()
    ) {
        parent::__construct();
    }

    /**
     * @return array{items:array,pagination:array}
     */
    public function listComments(array $filters, int $page, int $pageSize): array
    {
        $query = Comment::query()
            ->with([
                'user:id,username,nickname,avatar_file_id',
                'resource:id,title,resource_no',
                'replyToUser:id,username,nickname',
            ])
            ->orderByDesc('id');

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        }
        if (!empty($filters['resource_id'])) {
            $query->where('resource_id', (int)$filters['resource_id']);
        }
        if (!empty($filters['user_id'])) {
            $query->where('user_id', (int)$filters['user_id']);
        }
        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('content', 'like', $kw)
                    ->orWhereHas('user', function ($uq) use ($kw) {
                        $uq->where('username', 'like', $kw)->orWhere('nickname', 'like', $kw);
                    })
                    ->orWhereHas('resource', function ($rq) use ($kw) {
                        $rq->where('title', 'like', $kw)->orWhere('resource_no', 'like', $kw);
                    });
            });
        }
        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }
        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            $items[] = $this->formatItem($row);
        }

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
        ];
    }

    public function detail(int $id): array
    {
        /** @var Comment|null $comment */
        $comment = Comment::query()
            ->with([
                'user:id,username,nickname,email,mobile',
                'resource:id,title,resource_no',
                'chapter:id,title,chapter_no',
                'replyToUser:id,username,nickname',
                'parent:id,content,user_id,status',
            ])
            ->find($id);
        if (!$comment) {
            throw new BusinessException('评论不存在', 40460);
        }

        $data = $this->formatItem($comment, true);
        $data['risk'] = $this->riskService->evaluate((string)$comment->content);
        return $data;
    }

    public function updateStatus(int $id, int $status): array
    {
        if (!array_key_exists($status, self::STATUS_LABELS)) {
            throw new BusinessException('无效的评论状态', 42201);
        }
        /** @var Comment|null $comment */
        $comment = Comment::query()->find($id);
        if (!$comment) {
            throw new BusinessException('评论不存在', 40460);
        }
        $before = (int)$comment->status;
        $comment->status = $status;
        $comment->save();

        if ($before !== 1 && $status === 1 && $comment->resource_id) {
            $this->bumpResourceCommentCount((int)$comment->resource_id, 1);
        } elseif ($before === 1 && $status !== 1 && $comment->resource_id) {
            $this->bumpResourceCommentCount((int)$comment->resource_id, -1);
        }

        return $this->detail($id);
    }

    protected function bumpResourceCommentCount(int $resourceId, int $delta): void
    {
        $stat = ResourceStatistic::query()->firstOrCreate(
            ['resource_id' => $resourceId],
            [
                'view_count' => 0,
                'unique_view_count' => 0,
                'download_count' => 0,
                'purchase_count' => 0,
                'like_count' => 0,
                'favorite_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'rating_count' => 0,
                'rating_total' => 0,
                'rating_average' => 0,
                'revenue_amount' => 0,
            ]
        );

        if ($delta > 0) {
            ResourceStatistic::query()->where('id', (int)$stat->id)->increment('comment_count', $delta);
        } elseif ($delta < 0) {
            ResourceStatistic::query()
                ->where('id', (int)$stat->id)
                ->where('comment_count', '>', 0)
                ->decrement('comment_count', abs($delta));
        }
    }

    public function approve(int $id): array
    {
        return $this->updateStatus($id, 1);
    }

    public function hide(int $id): array
    {
        return $this->updateStatus($id, 2);
    }

    public function reject(int $id): array
    {
        return $this->updateStatus($id, 3);
    }

    /**
     * @param list<int> $ids
     */
    public function batchStatus(array $ids, int $status): int
    {
        if (!array_key_exists($status, self::STATUS_LABELS)) {
            throw new BusinessException('无效的评论状态', 42201);
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_filter($ids, fn ($id) => $id > 0);
        if ($ids === []) {
            throw new BusinessException('请选择评论', 42201);
        }
        return (int)Comment::query()->whereIn('id', $ids)->update(['status' => $status]);
    }

    public function destroy(int $id): void
    {
        /** @var Comment|null $comment */
        $comment = Comment::query()->find($id);
        if (!$comment) {
            throw new BusinessException('评论不存在', 40460);
        }
        $comment->delete();
    }

    public function riskConfig(): array
    {
        $raw = (string)$this->configService->get('comment.sensitive_words', '');
        $words = array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,，]+/u', $raw) ?: []
        )));

        return [
            'enabled' => $this->configService->getBool('comment.enabled', true),
            'require_review' => $this->configService->getBool('comment.require_review', true),
            'sensitive_action' => $this->configService->getString('comment.sensitive_action', 'pending'),
            'block_links' => $this->configService->getBool('comment.block_links', false),
            'min_interval_seconds' => $this->configService->getInt('comment.min_interval_seconds', 30),
            'max_length' => $this->configService->getInt('comment.max_length', 1000),
            'min_length' => $this->configService->getInt('comment.min_length', 2),
            'sensitive_words_count' => count($words),
        ];
    }

    protected function formatItem(Comment $comment, bool $detail = false): array
    {
        $user = $comment->user;
        $resource = $comment->resource;
        $data = [
            'id' => (int)$comment->id,
            'user_id' => (int)$comment->user_id,
            'user' => $user ? [
                'id' => (int)$user->id,
                'username' => (string)$user->username,
                'nickname' => (string)($user->nickname ?? ''),
            ] : null,
            'resource_id' => $comment->resource_id ? (int)$comment->resource_id : null,
            'resource' => $resource ? [
                'id' => (int)$resource->id,
                'title' => (string)$resource->title,
                'resource_no' => (string)($resource->resource_no ?? ''),
            ] : null,
            'chapter_id' => $comment->chapter_id ? (int)$comment->chapter_id : null,
            'parent_id' => $comment->parent_id ? (int)$comment->parent_id : null,
            'root_id' => $comment->root_id ? (int)$comment->root_id : null,
            'content' => (string)$comment->content,
            'like_count' => (int)$comment->like_count,
            'reply_count' => (int)$comment->reply_count,
            'status' => (int)$comment->status,
            'status_label' => self::STATUS_LABELS[(int)$comment->status] ?? '未知',
            'is_top' => (int)$comment->is_top,
            'ip_address' => (string)($comment->ip_address ?? ''),
            'created_at' => $this->formatTime($comment->created_at),
            'updated_at' => $this->formatTime($comment->updated_at),
        ];

        if ($detail) {
            $data['reply_to_user'] = $comment->replyToUser ? [
                'id' => (int)$comment->replyToUser->id,
                'username' => (string)$comment->replyToUser->username,
                'nickname' => (string)($comment->replyToUser->nickname ?? ''),
            ] : null;
            $data['chapter'] = $comment->chapter ? [
                'id' => (int)$comment->chapter->id,
                'title' => (string)($comment->chapter->title ?? ''),
                'chapter_no' => (string)($comment->chapter->chapter_no ?? ''),
            ] : null;
            $data['parent'] = $comment->parent ? [
                'id' => (int)$comment->parent->id,
                'content' => (string)$comment->parent->content,
                'status' => (int)$comment->parent->status,
            ] : null;
            $data['metadata'] = $comment->metadata;
        }

        return $data;
    }

    protected function formatTime($value): ?string
    {
        if (!$value) {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        return $value->format('Y-m-d H:i:s');
    }
}

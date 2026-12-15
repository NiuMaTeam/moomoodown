<?php

namespace app\api\comment\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Comment;
use app\common\model\CommentLike;
use app\common\model\Resource;
use app\common\model\ResourceStatistic;
use app\common\model\User;
use app\common\service\CommentRiskService;
use app\common\service\NotificationService;
use support\Db;
use support\Request;

class CommentService extends BasicService
{
    public const STATUS_PENDING = 0;
    public const STATUS_VISIBLE = 1;
    public const STATUS_HIDDEN = 2;
    public const STATUS_REJECTED = 3;

    public function __construct(
        protected CommentRiskService $riskService = new CommentRiskService()
    ) {
        parent::__construct();
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    public function listForResource(int $resourceId, int $page, int $pageSize, ?int $viewerId = null): array
    {
        $this->requirePublishedResource($resourceId);

        $page = max(1, $page);
        $pageSize = min(50, max(1, $pageSize));

        $rootQuery = Comment::query()
            ->where('resource_id', $resourceId)
            ->whereNull('parent_id')
            ->where(function ($q) use ($viewerId) {
                $q->where('status', self::STATUS_VISIBLE);
                if ($viewerId) {
                    $q->orWhere(function ($own) use ($viewerId) {
                        $own->where('user_id', $viewerId)
                            ->where('status', self::STATUS_PENDING);
                    });
                }
            })
            ->orderByDesc('is_top')
            ->orderByDesc('id');

        $result = $rootQuery->paginate($pageSize, ['*'], 'page', $page);
        /** @var list<Comment> $roots */
        $roots = array_values($result->items());
        $rootIds = array_map(fn (Comment $c) => (int)$c->id, $roots);

        $repliesByRoot = [];
        if ($rootIds !== []) {
            $replyRows = Comment::query()
                ->where('resource_id', $resourceId)
                ->whereIn('root_id', $rootIds)
                ->whereNotNull('parent_id')
                ->where(function ($q) use ($viewerId) {
                    $q->where('status', self::STATUS_VISIBLE);
                    if ($viewerId) {
                        $q->orWhere(function ($own) use ($viewerId) {
                            $own->where('user_id', $viewerId)
                                ->where('status', self::STATUS_PENDING);
                        });
                    }
                })
                ->orderBy('id')
                ->get();

            foreach ($replyRows as $reply) {
                $repliesByRoot[(int)$reply->root_id][] = $reply;
            }
        }

        $allComments = $roots;
        foreach ($repliesByRoot as $group) {
            foreach ($group as $reply) {
                $allComments[] = $reply;
            }
        }

        $this->eagerLoadUsers($allComments);
        $likedIds = $this->likedCommentIds($viewerId, $allComments);

        $items = [];
        foreach ($roots as $root) {
            $item = $this->formatComment($root, $likedIds);
            $item['replies'] = [];
            foreach ($repliesByRoot[(int)$root->id] ?? [] as $reply) {
                $item['replies'][] = $this->formatComment($reply, $likedIds);
            }
            $items[] = $item;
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

    /**
     * @return array<string, mixed>
     */
    public function createComment(int $resourceId, int $userId, array $data, Request $request): array
    {
        $resource = $this->requirePublishedResource($resourceId);
        if (!(new \app\common\service\ConfigService())->getBool('comment.enabled', true)) {
            throw new BusinessException('评论功能当前已关闭', 42260);
        }
        if (!(int)$resource->allow_comment) {
            throw new BusinessException('该资源暂未开放评论', 42261);
        }

        $content = trim((string)($data['content'] ?? ''));
        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        $chapterId = !empty($data['chapter_id']) ? (int)$data['chapter_id'] : null;

        $risk = $this->riskService->evaluate($content, $userId);
        if (!$risk['allowed']) {
            throw new BusinessException($risk['reason'] ?: '评论无法发布', 42262);
        }

        // 命中敏感词的内容统一替换为 ***，再落库与返回
        $masked = $this->riskService->maskSensitiveWords($content);
        $storedContent = $masked['masked'] ? $masked['content'] : $content;

        // @提及：只保留真实存在且状态正常的用户，避免脏数据与自我通知
        $mentioned = $this->resolveMentions($data['mentions'] ?? [], $userId);

        $this->assertMinInterval($userId);

        $parent = null;
        $rootId = null;
        $replyToUserId = null;
        if ($parentId) {
            /** @var Comment|null $parent */
            $parent = Comment::query()
                ->where('resource_id', $resourceId)
                ->whereIn('status', [self::STATUS_VISIBLE, self::STATUS_PENDING])
                ->find($parentId);
            if (!$parent) {
                throw new BusinessException('回复的评论不存在', 40461);
            }
            $rootId = $parent->root_id ? (int)$parent->root_id : (int)$parent->id;
            $replyToUserId = (int)$parent->user_id;
            if (!$chapterId && $parent->chapter_id) {
                $chapterId = (int)$parent->chapter_id;
            }
        }

        $status = (int)$risk['status'];

        /** @var Comment $comment */
        $comment = Db::transaction(function () use (
            $resourceId,
            $userId,
            $storedContent,
            $mentioned,
            $parentId,
            $rootId,
            $replyToUserId,
            $chapterId,
            $status,
            $parent,
            $request
        ) {
            $row = Comment::query()->create([
                'user_id' => $userId,
                'resource_id' => $resourceId,
                'chapter_id' => $chapterId,
                'parent_id' => $parentId,
                'root_id' => $rootId,
                'reply_to_user_id' => $replyToUserId,
                'content' => $storedContent,
                'like_count' => 0,
                'reply_count' => 0,
                'status' => $status,
                'is_top' => 0,
                'ip_address' => (string)$request->getRealIp(),
                'metadata' => $mentioned === [] ? null : [
                    'mentions' => array_map(static fn ($u) => [
                        'id' => (int)$u['id'],
                        'name' => (string)$u['name'],
                    ], $mentioned),
                ],
            ]);

            if ($parent) {
                Comment::query()->where('id', (int)$parent->id)->increment('reply_count');
                if ($rootId && $rootId !== (int)$parent->id) {
                    Comment::query()->where('id', $rootId)->increment('reply_count');
                }
            }

            if ($status === self::STATUS_VISIBLE) {
                $this->bumpResourceCommentCount($resourceId, 1);
            }

            return $row;
        });

        if ($mentioned !== []) {
            $this->notifyMentions($resourceId, $userId, $mentioned, $storedContent, (int)$comment->id);
        }

        // 创建后的即时响应必须与列表接口加载相同的用户身份关系，
        // 否则刚发表时缺少等级/VIP 图标，刷新列表后才会出现。
        $this->eagerLoadUsers([$comment]);

        $formatted = $this->formatComment($comment, []);
        $formatted['replies'] = [];
        $formatted['pending'] = $status === self::STATUS_PENDING;
        if ($status === self::STATUS_PENDING) {
            $formatted['message'] = '评论已提交，审核通过后将对其他用户可见';
        }

        return $formatted;
    }

    /**
     * @return array{liked:bool,like_count:int}
     */
    public function toggleLike(int $commentId, int $userId): array
    {
        /** @var Comment|null $comment */
        $comment = Comment::query()->find($commentId);
        if (!$comment || (int)$comment->status !== self::STATUS_VISIBLE) {
            throw new BusinessException('评论不存在', 40460);
        }

        return Db::transaction(function () use ($comment, $userId) {
            /** @var CommentLike|null $existing */
            $existing = CommentLike::query()
                ->where('comment_id', (int)$comment->id)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                $existing->delete();
                Comment::query()->where('id', (int)$comment->id)
                    ->where('like_count', '>', 0)
                    ->decrement('like_count');
                $liked = false;
            } else {
                CommentLike::query()->create([
                    'comment_id' => (int)$comment->id,
                    'user_id' => $userId,
                ]);
                Comment::query()->where('id', (int)$comment->id)->increment('like_count');
                $liked = true;
            }

            $fresh = Comment::query()->find((int)$comment->id);

            return [
                'liked' => $liked,
                'like_count' => (int)($fresh?->like_count ?? 0),
            ];
        });
    }

    /**
     * 校验 @提及 的用户：去重、排除自己、限制数量、只保留正常状态用户。
     *
     * @param mixed $rawIds
     * @return list<array{id:int,name:string}>
     */
    protected function resolveMentions($rawIds, int $actorId): array
    {
        if (!is_array($rawIds)) {
            return [];
        }
        $ids = [];
        foreach ($rawIds as $id) {
            $id = (int)$id;
            if ($id > 0 && $id !== $actorId) {
                $ids[$id] = $id;
            }
        }
        $ids = array_slice(array_values($ids), 0, 10);
        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where('status', 1)
            ->get(['id', 'username', 'nickname'])
            ->map(static fn ($u) => [
                'id' => (int)$u->id,
                'name' => (string)($u->nickname ?: $u->username),
            ])
            ->values()
            ->all();
    }

    /**
     * 给被 @ 的用户发送站内通知。
     *
     * @param list<array{id:int,name:string}> $mentioned
     */
    protected function notifyMentions(int $resourceId, int $actorId, array $mentioned, string $content, int $commentId): void
    {
        $actor = User::query()->find($actorId, ['id', 'username', 'nickname']);
        $actorName = (string)($actor?->nickname ?: $actor?->username ?: '有人');

        $resource = Resource::query()
            ->with(['primaryCategory:id,slug'])
            ->find($resourceId, ['id', 'title', 'slug', 'primary_category_id']);
        $categorySlug = (string)($resource?->primaryCategory?->slug ?? '');
        $link = '';
        if ($resource) {
            $base = $categorySlug !== ''
                ? '/resource/' . $categorySlug . '/' . (int)$resource->id
                : '/resource/notice/' . (int)$resource->id;
            // 带上评论锚点，点开站内信直接定位到那条评论
            $link = $base . ($commentId > 0 ? '#comment-' . $commentId : '');
        }

        $snippet = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
        if (mb_strlen($snippet) > 80) {
            $snippet = mb_substr($snippet, 0, 80) . '…';
        }
        $title = $resource ? '在《' . (string)$resource->title . '》的评论中提到了你' : '在评论中提到了你';

        $service = new NotificationService();
        foreach ($mentioned as $user) {
            try {
                $service->sendToUser((int)$user['id'], $title, $actorName . '：' . $snippet, [
                    'type' => 'mention',
                    'link' => $link,
                    'sender_type' => 'user',
                    'sender_id' => $actorId,
                    'data' => [
                        'comment_id' => $commentId,
                        'resource_id' => $resourceId,
                        'actor_name' => $actorName,
                    ],
                ]);
            } catch (\Throwable $e) {
                // 通知失败不影响评论提交
                continue;
            }
        }
    }

    /**
     * @return list<array{id:int,name:string}>
     */
    protected function commentMentions(Comment $comment): array
    {
        $meta = $comment->metadata;
        if (is_string($meta)) {
            $meta = json_decode($meta, true);
        }
        if (!is_array($meta) || !isset($meta['mentions']) || !is_array($meta['mentions'])) {
            return [];
        }
        $rows = [];
        foreach ($meta['mentions'] as $row) {
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $rows[] = ['id' => (int)$row['id'], 'name' => (string)($row['name'] ?? '')];
        }
        return $rows;
    }

    protected function requirePublishedResource(int $resourceId): Resource
    {
        /** @var Resource|null $resource */
        $resource = ApiPresenter::publishedResourceQuery()->find($resourceId);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40401);
        }

        return $resource;
    }

    protected function assertMinInterval(int $userId): void
    {
        $seconds = $this->riskService->minIntervalSeconds();
        if ($seconds <= 0) {
            return;
        }

        $latest = Comment::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->value('created_at');
        if (!$latest) {
            return;
        }

        $ts = is_string($latest) ? strtotime($latest) : (method_exists($latest, 'getTimestamp') ? $latest->getTimestamp() : 0);
        if ($ts && (time() - $ts) < $seconds) {
            throw new BusinessException("请稍后再发，间隔至少 {$seconds} 秒", 42263);
        }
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

    /**
     * @param list<Comment> $comments
     */
    protected function eagerLoadUsers(array $comments): void
    {
        if ($comments === []) {
            return;
        }

        (new Comment())->newCollection($comments)->load([
            'user.avatarFile:id,url,path,original_name,file_type,extension',
            'user.userGrowthAccount.level:id,level,name,icon_file_id,color',
            'user.userGrowthAccount.level.iconFile:id,url',
            'user.userMembership.membershipLevel:id,name,code,icon_file_id,color',
            'user.userMembership.membershipLevel.iconFile:id,url',
            'replyToUser:id,username,nickname',
        ]);
    }

    /**
     * @param list<Comment> $comments
     * @return array<int, true>
     */
    protected function likedCommentIds(?int $viewerId, array $comments): array
    {
        if (!$viewerId || $comments === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map(fn (Comment $c) => (int)$c->id, $comments)));
        $liked = CommentLike::query()
            ->where('user_id', $viewerId)
            ->whereIn('comment_id', $ids)
            ->pluck('comment_id')
            ->all();

        $map = [];
        foreach ($liked as $id) {
            $map[(int)$id] = true;
        }

        return $map;
    }

    /**
     * @param array<int, true> $likedIds
     * @return array<string, mixed>
     */
    protected function formatComment(Comment $comment, array $likedIds): array
    {
        $user = $comment->user;
        $avatar = $user && $user->relationLoaded('avatarFile')
            ? ApiPresenter::fileStub($user->avatarFile)
            : null;
        $level = 1;
        $levelName = '';
        $levelIcon = null;
        $growth = null;
        if ($user && $user->relationLoaded('userGrowthAccount') && $user->userGrowthAccount) {
            $growth = $user->userGrowthAccount;
            if ($growth->relationLoaded('level') && $growth->level) {
                $level = (int)($growth->level->level ?: 1);
                $levelName = (string)($growth->level->name ?: '');
                $levelIcon = ApiPresenter::fileStub($growth->level->iconFile);
            }
        }
        $membership = $user && $user->relationLoaded('userMembership') ? $user->userMembership : null;
        $membershipActive = $membership
            && (int)$membership->status === 1
            && ($membership->expires_at === null || (string)$membership->expires_at > date('Y-m-d H:i:s'));
        $membershipLevel = $membershipActive ? $membership->membershipLevel : null;
        $membershipIcon = $membershipLevel ? ApiPresenter::fileStub($membershipLevel->iconFile) : null;

        $nickname = $user
            ? (string)($user->nickname ?: $user->username ?: '用户')
            : '用户';
        $replyTo = $comment->replyToUser;
        $replyToName = $replyTo
            ? (string)($replyTo->nickname ?: $replyTo->username ?: '')
            : null;

        return [
            'id' => (int)$comment->id,
            'resource_id' => (int)$comment->resource_id,
            'parent_id' => $comment->parent_id ? (int)$comment->parent_id : null,
            'root_id' => $comment->root_id ? (int)$comment->root_id : null,
            'content' => (string)$comment->content,
            'mentions' => $this->commentMentions($comment),
            'like_count' => (int)$comment->like_count,
            'reply_count' => (int)$comment->reply_count,
            'liked' => isset($likedIds[(int)$comment->id]),
            'is_top' => (int)$comment->is_top,
            'status' => (int)$comment->status,
            'created_at' => ApiPresenter::formatDatetime($comment->created_at),
            'user' => [
                'id' => $user ? (int)$user->id : 0,
                'nickname' => $nickname,
                'username' => $user ? (string)$user->username : '',
                'avatar_url' => $avatar['url'] ?? '',
                'is_verified' => ApiPresenter::userVerification($user)['verified'],
                'verification_label' => ApiPresenter::userVerification($user)['label'],
                'verification_icon_url' => ApiPresenter::userVerification($user)['icon_url'],
                'level' => $level,
                'level_name' => $levelName,
                'level_icon_url' => $levelIcon['url'] ?? '',
                'level_color' => (string)($growth?->level?->color ?? '#94a3b8'),
                'membership_name' => $membershipLevel ? (string)$membershipLevel->name : '',
                'membership_icon_url' => $membershipIcon['url'] ?? '',
                'membership_color' => $membershipLevel ? (string)($membershipLevel->color ?? '#f59e0b') : '',
            ],
            'reply_to_user' => $replyTo ? [
                'id' => (int)$replyTo->id,
                'nickname' => $replyToName,
                'username' => (string)$replyTo->username,
            ] : null,
        ];
    }
}

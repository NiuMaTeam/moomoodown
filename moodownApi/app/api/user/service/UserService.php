<?php

namespace app\api\user\service;

use app\api\support\ApiPresenter;
use app\api\support\UserNameRules;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\model\Notification;
use app\common\model\Order;
use app\common\model\Resource;
use app\common\model\ResourceDownloadLog;
use app\common\model\ResourceFavorite;
use app\common\model\User;
use app\common\model\UserResourceEntitlement;
use app\common\model\VerificationType;
use app\common\model\UserVerificationApplication;
use app\common\model\UserFollow;
use app\common\model\Comment;

class UserService extends BasicService
{
    public function publicProfile(int $userId, ?int $viewerId, int $page = 1, int $pageSize = 12): array
    {
        $user = User::query()->with([
            'avatarFile:id,url,path', 'profileBannerFile:id,url,path',
            'userMembership.membershipLevel.iconFile', 'userGrowthAccount.level',
        ])->where('status', 1)->find($userId);
        if (!$user) throw new BusinessException('用户不存在', 40430);
        $verification = ApiPresenter::userVerification($user);
        $resources = ApiPresenter::publishedResourceQuery()->with(ApiPresenter::resourceCardWith())
            ->where('user_id', $userId)->orderByDesc('is_top')->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($pageSize, ['*'], 'page', $page);
        $membership = $user->userMembership;
        // 会员状态以「启用 + 未过期」为准，过期后不再展示会员名与图标
        $membershipActive = $membership
            && (int)$membership->status === 1
            && ($membership->expires_at === null || (string)$membership->expires_at > date('Y-m-d H:i:s'));
        $membershipLevel = $membershipActive ? $membership->membershipLevel : null;
        $level = $user->userGrowthAccount?->level;
        return [
            'user' => [
                'id'=>(int)$user->id, 'name'=>(string)($user->nickname ?: $user->username),
                'avatar_url'=>(string)($user->avatarFile?->url ?? ''),
                'profile_banner_url'=>(string)($user->profileBannerFile?->url ?? ''),
                'bio'=>(string)($user->bio ?? ''), 'created_at'=>(string)$user->created_at,
                'is_verified'=>$verification['verified'], 'verification_label'=>$verification['label'],
                'verification_icon_url'=>$verification['icon_url'],
                'membership_name'=>(string)($membershipLevel?->name ?? ''),
                'membership_icon_url'=>(string)($membershipLevel?->iconFile?->url ?? ''),
                'membership_color'=>(string)($membershipLevel?->color ?? ''),
                'level'=>(int)($level?->level ?? 0), 'level_name'=>(string)($level?->name ?? ''),
                'resource_count'=>(int)Resource::query()->where('user_id',$userId)->where('status',2)->count(),
                'follower_count'=>(int)$user->followerRecords()->count(),
                'following_count'=>(int)$user->followingRecords()->count(),
                'is_self'=>$viewerId === $userId,
                'is_following'=>$viewerId ? UserFollow::query()->where('follower_id',$viewerId)->where('following_id',$userId)->exists() : false,
            ],
            'items'=>collect($resources->items())->map(fn($row)=>ApiPresenter::resourceCard($row))->values()->all(),
            'pagination'=>['page'=>(int)$resources->currentPage(),'page_size'=>(int)$resources->perPage(),'total'=>(int)$resources->total(),'total_pages'=>(int)$resources->lastPage()],
        ];
    }

    /**
     * 用户名 / 昵称 关键字搜索，供评论区 @提及 候选使用。
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $keyword, int $limit = 8, ?int $excludeId = null): array
    {
        $keyword = trim($keyword);
        if ($keyword === '') return [];
        $limit = min(20, max(1, $limit));

        $rows = $this->searchQuery($keyword, $limit, $excludeId);
        // 只有拼音/字母输入才需要拼音索引；结果不足时惰性补一批历史数据的索引后重查一次
        if ($rows->count() < $limit && preg_match('/^[a-zA-Z0-9]+$/', $keyword)) {
            $this->fillMissingPinyinIndex();
            $rows = $this->searchQuery($keyword, $limit, $excludeId);
        }

        return $rows->map(function (User $user) {
            $verification = ApiPresenter::userVerification($user);
            $level = $user->userGrowthAccount?->level;
            $nickname = trim((string)$user->nickname);
            // 昵称优先；没有昵称的账号用「用户+ID」，不要暴露纯数字用户名
            $name = $nickname !== '' ? $nickname : ('用户' . $user->id);
            return [
                'id' => (int)$user->id,
                'name' => $name,
                'nickname' => $nickname,
                'username' => (string)$user->username,
                'avatar_url' => (string)($user->avatarFile?->url ?? ''),
                'level' => (int)($level?->level ?? 1),
                'level_name' => (string)($level?->name ?? ''),
                'level_color' => (string)($level?->color ?? '#94a3b8'),
                'is_verified' => (bool)($verification['verified'] ?? false),
                'verification_icon_url' => (string)($verification['icon_url'] ?? ''),
            ];
        })->values()->all();
    }

    /**
     * 关键字命中：昵称 / 用户名 / 昵称全拼 / 昵称首字母。
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function searchQuery(string $keyword, int $limit, ?int $excludeId)
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';
        $prefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword) . '%';

        return User::query()
            ->with(['avatarFile:id,url,path', 'userGrowthAccount.level:id,level,name,color'])
            ->where('status', 1)
            ->when($excludeId, fn ($q) => $q->where('id', '<>', $excludeId))
            ->where(function ($q) use ($like) {
                $q->where('nickname', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('pinyin', 'like', $like)
                    ->orWhere('pinyin_abbr', 'like', $like);
            })
            ->orderByRaw(
                'CASE WHEN nickname LIKE ? THEN 0 WHEN pinyin LIKE ? THEN 1 WHEN pinyin_abbr LIKE ? THEN 2 WHEN username LIKE ? THEN 3 ELSE 4 END',
                [$prefix, $prefix, $prefix, $prefix]
            )
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'username', 'nickname', 'pinyin', 'pinyin_abbr', 'avatar_file_id']);
    }

    /** 历史数据或直接 SQL 写入的昵称可能没有拼音索引，分批补齐 */
    private function fillMissingPinyinIndex(int $batch = 50): void
    {
        $rows = User::query()
            ->where('nickname', '<>', '')
            ->where('pinyin', '')
            ->where('pinyin_abbr', '')
            ->limit($batch)
            ->get(['id', 'nickname']);

        foreach ($rows as $row) {
            [$full, $abbr] = \app\common\service\PinyinService::index((string)$row->nickname);
            User::query()->whereKey($row->id)->update(['pinyin' => $full, 'pinyin_abbr' => $abbr]);
        }
    }

    public function toggleFollow(int $viewerId, int $userId): array
    {
        if ($viewerId === $userId) throw new BusinessException('不能关注自己', 42274);
        if (!User::query()->where('id',$userId)->where('status',1)->exists()) throw new BusinessException('用户不存在', 40430);
        $row = UserFollow::query()->where('follower_id',$viewerId)->where('following_id',$userId)->first();
        if ($row) { $row->delete(); $following = false; }
        else { UserFollow::query()->create(['follower_id'=>$viewerId,'following_id'=>$userId]); $following = true; }
        return ['is_following'=>$following,'follower_count'=>(int)UserFollow::query()->where('following_id',$userId)->count()];
    }
    protected ?string $modelClass = User::class;

    public function verification(int $userId): array
    {
        $types = VerificationType::query()->where('status', 1)->where('code', '<>', 'platform')->with('iconFile')->orderBy('sort')->orderBy('id')->get()->map(fn($type) => [
            'id'=>(int)$type->id, 'name'=>(string)$type->name, 'code'=>(string)$type->code,
            'description'=>(string)$type->description, 'requirements'=>(string)($type->requirements ?? ''),
            'icon_url'=>(string)($type->iconFile?->url ?? ''),
        ])->values()->all();
        $application = UserVerificationApplication::query()->where('user_id', $userId)->whereIn('status', ['pending','approved','rejected'])->with('type.iconFile')->orderByDesc('id')->first();
        return ['types'=>$types, 'application'=>$application ? $this->formatVerificationApplication($application) : null];
    }

    public function applyVerification(int $userId, array $data): array
    {
        $type = VerificationType::query()->where('id', (int)$data['verification_type_id'])->where('status', 1)->first();
        if (!$type || (string)$type->code === 'platform') throw new BusinessException('认证类型不存在或不可申请', 40470);
        if (UserVerificationApplication::query()->where('user_id', $userId)->whereIn('status', ['pending','approved'])->exists()) {
            throw new BusinessException('已有审核中或已通过的认证', 42270);
        }
        $row = UserVerificationApplication::query()->create([
            'user_id'=>$userId, 'verification_type_id'=>(int)$type->id,
            'real_name'=>trim((string)($data['real_name'] ?? '')), 'contact'=>trim((string)($data['contact'] ?? '')),
            'statement'=>trim((string)($data['statement'] ?? '')), 'status'=>'pending',
        ]);
        return $this->formatVerificationApplication($row->load('type.iconFile'));
    }

    public function cancelVerification(int $userId): void
    {
        $row = UserVerificationApplication::query()->where('user_id', $userId)->whereIn('status', ['pending','approved'])->orderByDesc('id')->first();
        if (!$row) throw new BusinessException('当前没有可取消的认证', 42273);
        $row->status = 'cancelled';
        $row->review_note = '用户主动取消认证';
        $row->reviewed_at = date('Y-m-d H:i:s');
        $row->save();
    }

    private function formatVerificationApplication(UserVerificationApplication $row): array
    {
        return ['id'=>(int)$row->id,'type_name'=>(string)($row->type?->name ?? ''),'type_code'=>(string)($row->type?->code ?? ''),'icon_url'=>(string)($row->type?->iconFile?->url ?? ''),'real_name'=>(string)$row->real_name,'contact'=>(string)$row->contact,'statement'=>(string)$row->statement,'status'=>(string)$row->status,'review_note'=>(string)$row->review_note,'created_at'=>(string)$row->created_at,'reviewed_at'=>$row->reviewed_at ? (string)$row->reviewed_at : null];
    }

    /**
     * 用户中心概览：统计、订单角标、会员摘要、未读消息
     *
     * @return array<string, mixed>
     */
    public function overview(int $userId): array
    {
        $user = User::query()->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在', 40401);
        }

        $now = date('Y-m-d H:i:s');
        $purchases = UserResourceEntitlement::query()
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->count();

        $favorites = ResourceFavorite::query()->where('user_id', $userId)->count();
        $downloads = (int)ResourceDownloadLog::query()
            ->where('user_id', $userId)
            ->where('status', 1)
            ->selectRaw('COUNT(DISTINCT resource_id) as aggregate')
            ->value('aggregate');
        $published = Resource::query()->where('user_id', $userId)->count();
        $comments = Comment::query()->where('user_id', $userId)->count();
        $unreadNotifications = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->count();

        $orderCounts = [
            'pending_payment' => Order::query()->where('user_id', $userId)->where('status', 0)->count(),
            'paid' => Order::query()->where('user_id', $userId)->where('status', 1)->count(),
            'completed' => Order::query()->where('user_id', $userId)->where('status', 2)->count(),
            'refunding' => Order::query()->where('user_id', $userId)->where('status', 4)->count(),
        ];

        return [
            'user' => ApiPresenter::formatUser($user),
            'stats' => [
                'purchases' => (int)$purchases,
                'favorites' => (int)$favorites,
                'downloads' => (int)$downloads,
                'published' => (int)$published,
                'comments' => (int)$comments,
            ],
            'orders' => $orderCounts,
            'unread_notifications' => (int)$unreadNotifications,
        ];
    }

    /**
     * 资源库列表
     *
     * @return array{items:list<array>,pagination:array}
     */
    public function assets(int $userId, string $type, int $page, int $pageSize): array
    {
        $type = strtolower(trim($type));
        $page = max(1, $page);
        $pageSize = min(50, max(1, $pageSize));

        return match ($type) {
            'purchases' => $this->listPurchases($userId, $page, $pageSize),
            'favorites' => $this->listFavorites($userId, $page, $pageSize),
            'downloads' => $this->listDownloads($userId, $page, $pageSize),
            'published' => $this->listPublished($userId, $page, $pageSize),
            'comments' => $this->listComments($userId, $page, $pageSize),
            default => throw new BusinessException('不支持的资源库类型', 42201),
        };
    }

    public function orders(int $userId, string $status, int $page, int $pageSize): array
    {
        $statuses = ['all' => null, 'pending_payment' => 0, 'paid' => 1, 'completed' => 2, 'refunding' => 4];
        if (!array_key_exists($status, $statuses)) {
            throw new BusinessException('不支持的订单状态', 42201);
        }
        $page = max(1, $page);
        $pageSize = min(50, max(1, $pageSize));
        $query = Order::query()->where('user_id', $userId)
            ->with(['orderItems.itemCoverFile:id,url,original_name,file_type,extension'])
            ->orderByDesc('id');
        if ($statuses[$status] !== null) {
            $query->where('status', $statuses[$status]);
        }
        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $order) {
            $items[] = [
                'id' => (int)$order->id,
                'order_no' => (string)$order->order_no,
                'order_type' => (string)$order->order_type,
                'status' => (int)$order->status,
                'pay_amount' => (float)$order->pay_amount,
                'created_at' => ApiPresenter::formatDatetime($order->created_at),
                'paid_at' => ApiPresenter::formatDatetime($order->paid_at),
                'items' => $order->orderItems->map(fn ($item) => [
                    'id' => (int)$item->id,
                    'title' => (string)$item->item_title,
                    'quantity' => (int)$item->quantity,
                    'pay_amount' => (float)$item->pay_amount,
                    'cover_url' => ApiPresenter::fileStub($item->itemCoverFile)['url'] ?? '',
                ])->values()->all(),
            ];
        }
        return $this->paginatedResult($items, $result);
    }

    /**
     * 更新个人资料（昵称 / 简介 / 性别 / 生日 / 头像）
     *
     * @param array{
     *   nickname?:string,
     *   bio?:string,
     *   gender?:int,
     *   birthday?:string|null,
     *   avatar_file_id?:int|null
     * } $payload
     * @return array{user:array}
     */
    public function updateProfile(int $userId, array $payload): array
    {
        $user = User::query()->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在', 40401);
        }

        $changed = false;
        if (array_key_exists('nickname', $payload)) {
            $nickname = UserNameRules::assertFormat((string)$payload['nickname']);
            if ((string)$user->nickname !== $nickname) {
                UserNameRules::assertUniqueNickname($nickname, $userId);
                $user->nickname = $nickname;
                $changed = true;
            }
        }

        if (array_key_exists('bio', $payload)) {
            $bio = trim((string)$payload['bio']);
            if (mb_strlen($bio) > 200) {
                throw new BusinessException('简介最多 200 个字符', 42201);
            }
            $user->bio = $bio;
            $changed = true;
        }

        if (array_key_exists('gender', $payload) && $payload['gender'] !== null && $payload['gender'] !== '') {
            $gender = (int)$payload['gender'];
            if (!in_array($gender, [0, 1, 2], true)) {
                throw new BusinessException('性别参数不正确', 42201);
            }
            $user->gender = $gender;
            $changed = true;
        }

        if (array_key_exists('birthday', $payload)) {
            $birthday = $payload['birthday'];
            if ($birthday === null || $birthday === '') {
                $user->birthday = null;
                $changed = true;
            } else {
                $ts = strtotime((string)$birthday);
                if ($ts === false) {
                    throw new BusinessException('生日格式不正确', 42201);
                }
                if ($ts > time()) {
                    throw new BusinessException('生日不能是未来日期', 42201);
                }
                $user->birthday = date('Y-m-d', $ts);
                $changed = true;
            }
        }

        if (array_key_exists('avatar_file_id', $payload)) {
            $avatarId = $payload['avatar_file_id'];
            if ($avatarId === null || $avatarId === '' || (int)$avatarId <= 0) {
                $user->avatar_file_id = null;
                $changed = true;
            } else {
                $file = File::query()->find((int)$avatarId);
                if (!$file || (int)$file->status !== 1) {
                    throw new BusinessException('头像文件不存在', 40402);
                }
                if ((string)$file->file_type !== 'image') {
                    throw new BusinessException('头像必须是图片文件', 42210);
                }
                // 仅允许使用自己上传的文件
                if ((int)($file->user_id ?? 0) !== $userId) {
                    throw new BusinessException('无权使用该头像文件', 40302);
                }
                $user->avatar_file_id = (int)$file->id;
                $changed = true;
            }
        }

        if (array_key_exists('profile_banner_file_id', $payload)) {
            $bannerId = $payload['profile_banner_file_id'];
            if ($bannerId === null || $bannerId === '' || (int)$bannerId <= 0) {
                $user->profile_banner_file_id = null;
                $changed = true;
            } else {
                $file = File::query()->find((int)$bannerId);
                if (!$file || (int)$file->status !== 1) throw new BusinessException('个人横幅文件不存在', 40402);
                if ((string)$file->file_type !== 'image') throw new BusinessException('个人横幅必须是图片文件', 42210);
                if ((int)($file->user_id ?? 0) !== $userId) throw new BusinessException('无权使用该个人横幅', 40302);
                $user->profile_banner_file_id = (int)$file->id;
                $changed = true;
            }
        }

        if ($changed) {
            $user->save();
        }

        $user->refresh();
        $user->unsetRelation('avatarFile');

        return [
            'user' => ApiPresenter::formatUser($user),
        ];
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    protected function listPurchases(int $userId, int $page, int $pageSize): array
    {
        $now = date('Y-m-d H:i:s');
        $query = UserResourceEntitlement::query()
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->with([
                'resource' => fn ($q) => $q->with(ApiPresenter::resourceCardWith()),
            ])
            ->orderByDesc('id');

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            /** @var UserResourceEntitlement $row */
            if (!$row->resource) {
                continue;
            }
            $card = ApiPresenter::resourceCard($row->resource);
            $items[] = $this->assetItem($card, [
                'meta' => '获得于 ' . $this->relativeLabel(ApiPresenter::formatDatetime($row->created_at)),
                'status' => $this->entitlementStatusLabel($row),
                'occurred_at' => ApiPresenter::formatDatetime($row->created_at),
            ]);
        }

        return $this->paginatedResult($items, $result);
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    protected function listFavorites(int $userId, int $page, int $pageSize): array
    {
        $query = ResourceFavorite::query()
            ->where('user_id', $userId)
            ->with([
                'resource' => fn ($q) => $q->with(ApiPresenter::resourceCardWith()),
            ])
            ->orderByDesc('id');

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            /** @var ResourceFavorite $row */
            if (!$row->resource) {
                continue;
            }
            $card = ApiPresenter::resourceCard($row->resource);
            $items[] = $this->assetItem($card, [
                'meta' => '收藏于 ' . $this->relativeLabel(ApiPresenter::formatDatetime($row->created_at)),
                'status' => '已收藏',
                'occurred_at' => ApiPresenter::formatDatetime($row->created_at),
            ]);
        }

        return $this->paginatedResult($items, $result);
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    protected function listDownloads(int $userId, int $page, int $pageSize): array
    {
        // 同一资源多次下载只保留最近一条
        $latestIds = ResourceDownloadLog::query()
            ->selectRaw('MAX(id) as id')
            ->where('user_id', $userId)
            ->where('status', 1)
            ->groupBy('resource_id')
            ->pluck('id')
            ->all();

        $query = ResourceDownloadLog::query()
            ->whereIn('id', $latestIds ?: [0])
            ->with([
                'resource' => fn ($q) => $q->with(ApiPresenter::resourceCardWith()),
            ])
            ->orderByDesc('id');

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            /** @var ResourceDownloadLog $row */
            if (!$row->resource) {
                continue;
            }
            $card = ApiPresenter::resourceCard($row->resource);
            $items[] = $this->assetItem($card, [
                'meta' => $this->relativeLabel(ApiPresenter::formatDatetime($row->created_at)),
                'status' => '下载成功',
                'occurred_at' => ApiPresenter::formatDatetime($row->created_at),
            ]);
        }

        return $this->paginatedResult($items, $result);
    }

    /**
     * @return array{items:list<array>,pagination:array}
     */
    protected function listPublished(int $userId, int $page, int $pageSize): array
    {
        $query = Resource::query()
            ->where('user_id', $userId)
            ->with(ApiPresenter::resourceCardWith())
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $resource) {
            /** @var Resource $resource */
            $card = ApiPresenter::resourceCard($resource);
            $items[] = $this->assetItem($card, [
                'meta' => '更新于 ' . $this->relativeLabel(ApiPresenter::formatDatetime($resource->updated_at ?: $resource->published_at)),
                'status' => $this->resourceStatusLabel((int)$resource->status),
                'occurred_at' => ApiPresenter::formatDatetime($resource->updated_at ?: $resource->published_at),
            ]);
        }

        return $this->paginatedResult($items, $result);
    }

    protected function listComments(int $userId, int $page, int $pageSize): array
    {
        $query = Comment::query()->where('user_id',$userId)->with(['resource'=>fn($q)=>$q->with(ApiPresenter::resourceCardWith())])->orderByDesc('id');
        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            if (!$row->resource) continue;
            $card = ApiPresenter::resourceCard($row->resource);
            $items[] = $this->assetItem($card, ['meta'=>mb_strimwidth(strip_tags((string)$row->content),0,70,'…','UTF-8'),'status'=>'我的评论','occurred_at'=>ApiPresenter::formatDatetime($row->created_at)]);
        }
        return $this->paginatedResult($items, $result);
    }

    /**
     * @param array<string, mixed> $card
     * @param array{meta:string,status:string,occurred_at:?string} $extra
     * @return array<string, mixed>
     */
    protected function assetItem(array $card, array $extra): array
    {
        return [
            'id' => $card['id'],
            'title' => $card['title'],
            'category' => $card['category']['slug'] ?? 'r',
            'category_name' => $card['category']['name'] ?? '',
            'image' => $card['cover_url'] ?? '',
            'meta' => $extra['meta'],
            'status' => $extra['status'],
            'occurred_at' => $extra['occurred_at'],
            'resource' => $card,
        ];
    }

    protected function entitlementStatusLabel(UserResourceEntitlement $row): string
    {
        if ($row->expires_at) {
            return '有效期至 ' . date('Y-m-d', strtotime((string)$row->expires_at));
        }

        return match ((string)$row->source_type) {
            'membership' => '会员权益',
            'points' => '积分兑换',
            'gift', 'admin' => '赠送',
            'free' => '免费获取',
            default => '可下载',
        };
    }

    protected function resourceStatusLabel(int $status): string
    {
        return match ($status) {
            0 => '草稿',
            1 => '审核中',
            2 => '已发布',
            3 => '已下架',
            default => '未知',
        };
    }

    protected function relativeLabel(?string $datetime): string
    {
        if (!$datetime) {
            return '';
        }

        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }

        $diff = time() - $ts;
        if ($diff < 60) {
            return '刚刚';
        }
        if ($diff < 3600) {
            return (int)floor($diff / 60) . ' 分钟前';
        }
        if ($diff < 86400) {
            return (int)floor($diff / 3600) . ' 小时前';
        }
        if ($diff < 864000) {
            return (int)floor($diff / 86400) . ' 天前';
        }

        return date('Y-m-d', $ts);
    }

    /**
     * @param list<array> $items
     * @return array{items:list<array>,pagination:array}
     */
    protected function paginatedResult(array $items, mixed $result): array
    {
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
}

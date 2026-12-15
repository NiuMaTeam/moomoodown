<?php

namespace app\admin\user\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\MembershipLevel;
use app\common\model\MembershipOrder;
use app\common\model\Order;
use app\common\model\User;
use app\common\model\UserMembership;
use app\common\model\UserSession;
use app\common\model\UserVerificationApplication;
use app\common\service\NotificationService;
use Carbon\Carbon;

class UserService extends BasicService
{
    protected ?string $modelClass = User::class;

    public function __construct(
        protected NotificationService $notificationService = new NotificationService()
    ) {
    }

    /**
     * @return array{items:array,pagination:array}
     */
    public function listUsers(array $filters, int $page, int $pageSize): array
    {
        $query = User::query()
            ->with([
                'avatarFile:id,url,path',
                'userMembership.membershipLevel:id,code,name,color,duration_days',
                'userGrowthAccount.level:id,level,name,color',
                'userPointAccount:id,user_id,points,status',
                'userWallet:id,user_id,balance,status',
                'verificationApplications' => fn ($q) => $q->where('status', 'approved')->with('type.iconFile')->orderByDesc('reviewed_at')->orderByDesc('id'),
            ])
            ->orderByDesc('id');

        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('username', 'like', $kw)
                    ->orWhere('nickname', 'like', $kw)
                    ->orWhere('email', 'like', $kw)
                    ->orWhere('mobile', 'like', $kw);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        }

        if (!empty($filters['register_source'])) {
            $query->where('register_source', (string)$filters['register_source']);
        }

        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }

        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        $membershipStatus = $filters['membership_status'] ?? null;
        if ($membershipStatus === 'none') {
            $query->whereDoesntHave('userMembership');
        } elseif ($membershipStatus === 'active') {
            $query->whereHas('userMembership', fn ($q) => $q->where('status', 1));
        } elseif ($membershipStatus === 'expired') {
            $query->whereHas('userMembership', fn ($q) => $q->whereIn('status', [0, 2, 3]));
        }

        if (!empty($filters['membership_level_id'])) {
            $levelId = (int)$filters['membership_level_id'];
            $query->whereHas('userMembership', fn ($q) => $q->where('membership_level_id', $levelId));
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $user) {
            $items[] = $this->formatListItem($user);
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
        /** @var User|null $user */
        $user = User::query()
            ->with([
                'avatarFile:id,url,path,original_name',
                'userMembership.membershipLevel',
                'userGrowthAccount.level',
                'userPointAccount',
                'userWallet',
                'userAuthAccounts:id,user_id,provider,provider_user_id,provider_nickname,created_at',
                'verificationApplications' => fn ($q) => $q->where('status', 'approved')->with('type.iconFile')->orderByDesc('reviewed_at')->orderByDesc('id'),
            ])
            ->find($id);

        if (!$user) {
            throw new BusinessException('用户不存在', 40430);
        }

        return $this->formatDetail($user);
    }

    public function updateStatus(int $id, int $status): array
    {
        /** @var User|null $user */
        $user = User::query()->find($id);
        if (!$user) {
            throw new BusinessException('用户不存在', 40430);
        }

        if (!in_array($status, [0, 1, 2], true)) {
            throw new BusinessException('无效的用户状态', 40030);
        }

        $user->status = $status;
        $user->save();

        return $this->detail($id);
    }

    /**
     * @param array{membership_level_id:int,days?:int|null,remark?:string|null} $params
     */
    public function grantMembership(int $userId, array $params, ?int $adminId = null): array
    {
        /** @var User|null $user */
        $user = User::query()->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在', 40430);
        }

        $levelId = (int)$params['membership_level_id'];
        /** @var MembershipLevel|null $level */
        $level = MembershipLevel::query()->where('status', 1)->find($levelId);
        if (!$level) {
            throw new BusinessException('会员等级不存在或已禁用', 40431);
        }

        $days = array_key_exists('days', $params) && $params['days'] !== null && $params['days'] !== ''
            ? (int)$params['days']
            : (int)($level->duration_days ?? 0);

        if ($days < 0) {
            throw new BusinessException('有效天数不能为负数', 40031);
        }

        $remark = trim((string)($params['remark'] ?? ''));
        $now = Carbon::now();
        /** @var UserMembership $membership */
        $membership = UserMembership::query()->firstOrNew(['user_id' => $userId]);

        $isActive = (int)($membership->status ?? 0) === 1
            && ($membership->expires_at === null || Carbon::parse($membership->expires_at)->gt($now));

        if (!$membership->exists || !$membership->started_at) {
            $membership->started_at = $now;
        } elseif (!$isActive) {
            $membership->started_at = $now;
        }

        if ($days === 0) {
            $membership->expires_at = null;
        } else {
            $base = $isActive && $membership->expires_at
                ? Carbon::parse($membership->expires_at)
                : $now->copy();
            if ($base->lt($now)) {
                $base = $now->copy();
            }
            $membership->expires_at = $base->addDays($days);
        }

        $order = MembershipOrder::query()->create([
            'order_no' => $this->makeMembershipOrderNo(),
            'user_id' => $userId,
            'membership_level_id' => $levelId,
            'membership_name' => (string)$level->name,
            'duration_days' => $days,
            'original_amount' => $level->original_price ?? $level->price ?? 0,
            'discount_amount' => 0,
            'pay_amount' => 0,
            'pay_type' => 'manual',
            'pay_status' => 1,
            'transaction_id' => null,
            'paid_at' => $now,
            'closed_at' => null,
            'refunded_at' => null,
            'remark' => ($remark !== '' ? $remark : '管理员后台开通')
                . ($adminId ? "（admin#{$adminId}）" : ''),
        ]);

        $membership->membership_level_id = $levelId;
        $membership->source = 'admin';
        $membership->source_id = (string)$order->id;
        $membership->status = 1;
        $membership->auto_renew = 0;
        $membership->save();

        $expireText = $membership->expires_at
            ? Carbon::parse($membership->expires_at)->format('Y-m-d H:i')
            : '永久';
        $this->notificationService->sendToUser(
            $userId,
            '会员已开通',
            sprintf('管理员已为您开通「%s」，有效期至 %s。', $level->name, $expireText),
            [
                'type' => 'system',
                'sender_type' => 'admin',
                'sender_id' => $adminId,
                'data' => [
                    'event' => 'membership_granted',
                    'membership_level_id' => $levelId,
                    'membership_order_id' => (int)$order->id,
                    'days' => $days,
                    'expires_at' => $this->formatTime($membership->expires_at),
                    'remark' => $remark,
                ],
            ]
        );

        return $this->detail($userId);
    }

    public function cancelMembership(int $userId, ?int $adminId = null): array
    {
        /** @var User|null $user */
        $user = User::query()->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在', 40430);
        }

        /** @var UserMembership|null $membership */
        $membership = UserMembership::query()
            ->with('membershipLevel:id,name')
            ->where('user_id', $userId)
            ->first();
        if (!$membership) {
            throw new BusinessException('该用户暂无会员记录', 40432);
        }

        $levelName = (string)($membership->membershipLevel?->name ?? '会员');
        $membership->status = 3;
        $membership->auto_renew = 0;
        $membership->save();

        $this->notificationService->sendToUser(
            $userId,
            '会员已取消',
            sprintf('您的「%s」权益已被管理员取消。如有疑问请联系客服。', $levelName),
            [
                'type' => 'system',
                'sender_type' => 'admin',
                'sender_id' => $adminId,
                'data' => [
                    'event' => 'membership_cancelled',
                    'membership_level_id' => (int)$membership->membership_level_id,
                ],
            ]
        );

        return $this->detail($userId);
    }

    public function cancelVerification(int $userId, ?int $adminId = null): array
    {
        $row = UserVerificationApplication::query()
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->first();
        if (!$row) {
            throw new BusinessException('该用户当前没有已通过的认证', 40473);
        }
        $row->status = 'rejected';
        $row->review_note = '管理员取消认证' . ($adminId ? "（admin#{$adminId}）" : '');
        $row->reviewed_by = $adminId ?: null;
        $row->reviewed_at = Carbon::now();
        $row->save();
        return $this->detail($userId);
    }

    public function resetPassword(int $userId, string $password, ?int $adminId = null): array
    {
        /** @var User|null $user */
        $user = User::query()->find($userId);
        if (!$user) {
            throw new BusinessException('用户不存在', 40430);
        }

        if (strlen($password) < 6 || strlen($password) > 64) {
            throw new BusinessException('密码长度需为 6-64 位', 40032);
        }

        $now = Carbon::now();
        $user->password_hash = password_hash($password, PASSWORD_BCRYPT);
        $user->password_changed_at = $now;
        $user->save();

        UserSession::query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => $now,
                'revoke_reason' => 'admin_reset_password',
            ]);

        $this->notificationService->sendToUser(
            $userId,
            '密码已重置',
            '管理员已重置您的登录密码，请使用新密码登录。如非本人操作请尽快联系客服。',
            [
                'type' => 'system',
                'sender_type' => 'admin',
                'sender_id' => $adminId,
                'data' => [
                    'event' => 'password_reset',
                ],
            ]
        );

        return [
            'id' => (int)$user->id,
            'password_changed_at' => $this->formatTime($user->password_changed_at),
        ];
    }

    protected function formatListItem(User $user): array
    {
        $verification = $user->verificationApplications->first();
        return [
            'id' => (int)$user->id,
            'username' => (string)($user->username ?? ''),
            'nickname' => (string)($user->nickname ?? ''),
            'avatar_url' => (string)($user->avatarFile?->url ?? ''),
            'email' => (string)($user->email ?? ''),
            'mobile' => (string)($user->mobile ?? ''),
            'gender' => (int)($user->gender ?? 0),
            'status' => (int)($user->status ?? 0),
            'register_source' => (string)($user->register_source ?? ''),
            'last_login_at' => $this->formatTime($user->last_login_at),
            'created_at' => $this->formatTime($user->created_at),
            'membership' => $this->formatMembership($user->userMembership),
            'growth' => $this->formatGrowth($user->userGrowthAccount),
            'points' => (int)($user->userPointAccount?->points ?? 0),
            'balance' => (string)($user->userWallet?->balance ?? '0.00'),
            'verification' => $verification && $verification->type ? [
                'id' => (int)$verification->id,
                'name' => (string)$verification->type->name,
                'icon_url' => (string)($verification->type->iconFile?->url ?? ''),
            ] : null,
        ];
    }

    protected function formatDetail(User $user): array
    {
        $data = $this->formatListItem($user);
        $data['bio'] = (string)($user->bio ?? '');
        $data['birthday'] = $user->birthday ? $this->formatTime($user->birthday, 'Y-m-d') : '';
        $data['email_verified_at'] = $this->formatTime($user->email_verified_at);
        $data['mobile_verified_at'] = $this->formatTime($user->mobile_verified_at);
        $data['register_ip'] = (string)($user->register_ip ?? '');
        $data['last_login_ip'] = (string)($user->last_login_ip ?? '');
        $data['updated_at'] = $this->formatTime($user->updated_at);
        $data['point_account'] = $user->userPointAccount ? [
            'points' => (int)$user->userPointAccount->points,
            'frozen_points' => (int)$user->userPointAccount->frozen_points,
            'total_earned' => (int)$user->userPointAccount->total_earned,
            'total_spent' => (int)$user->userPointAccount->total_spent,
            'status' => (int)$user->userPointAccount->status,
        ] : null;
        $data['wallet'] = $user->userWallet ? [
            'balance' => (string)$user->userWallet->balance,
            'frozen_balance' => (string)$user->userWallet->frozen_balance,
            'total_recharged' => (string)$user->userWallet->total_recharged,
            'total_consumed' => (string)$user->userWallet->total_consumed,
            'status' => (int)$user->userWallet->status,
        ] : null;
        $data['auth_accounts'] = $user->userAuthAccounts->map(fn ($row) => [
            'id' => (int)$row->id,
            'provider' => (string)$row->provider,
            'provider_user_id' => (string)$row->provider_user_id,
            'provider_nickname' => (string)($row->provider_nickname ?? ''),
            'created_at' => $this->formatTime($row->created_at),
        ])->values()->all();

        $data['orders'] = Order::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (Order $order) => [
                'id' => (int)$order->id,
                'order_no' => (string)$order->order_no,
                'order_type' => (string)$order->order_type,
                'status' => (int)$order->status,
                'payment_status' => (int)$order->payment_status,
                'pay_amount' => (string)$order->pay_amount,
                'paid_at' => $this->formatTime($order->paid_at),
                'created_at' => $this->formatTime($order->created_at),
            ])
            ->values()
            ->all();

        $data['membership_orders'] = MembershipOrder::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (MembershipOrder $order) => [
                'id' => (int)$order->id,
                'order_no' => (string)$order->order_no,
                'membership_level_id' => (int)$order->membership_level_id,
                'membership_name' => (string)$order->membership_name,
                'duration_days' => (int)$order->duration_days,
                'pay_amount' => (string)$order->pay_amount,
                'pay_type' => (string)$order->pay_type,
                'pay_status' => (int)$order->pay_status,
                'remark' => (string)($order->remark ?? ''),
                'paid_at' => $this->formatTime($order->paid_at),
                'created_at' => $this->formatTime($order->created_at),
            ])
            ->values()
            ->all();

        return $data;
    }

    protected function formatMembership(?UserMembership $membership): ?array
    {
        if (!$membership) {
            return null;
        }

        $level = $membership->membershipLevel;

        return [
            'id' => (int)$membership->id,
            'membership_level_id' => (int)$membership->membership_level_id,
            'level_code' => (string)($level?->code ?? ''),
            'level_name' => (string)($level?->name ?? ''),
            'level_color' => (string)($level?->color ?? ''),
            'source' => (string)($membership->source ?? ''),
            'started_at' => $this->formatTime($membership->started_at),
            'expires_at' => $this->formatTime($membership->expires_at),
            'is_permanent' => $membership->expires_at === null,
            'status' => (int)$membership->status,
            'auto_renew' => (int)$membership->auto_renew,
        ];
    }

    protected function formatGrowth(mixed $account): ?array
    {
        if (!$account) {
            return null;
        }

        $level = $account->level;

        return [
            'level_id' => (int)($account->level_id ?? 0),
            'level' => (int)($level?->level ?? 0),
            'level_name' => (string)($level?->name ?? ''),
            'level_color' => (string)($level?->color ?? ''),
            'experience' => (int)($account->experience ?? 0),
        ];
    }

    protected function makeMembershipOrderNo(): string
    {
        return 'M' . date('YmdHis') . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    protected function formatTime(mixed $value, string $format = 'Y-m-d H:i:s'): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format($format);
        }
        $ts = strtotime((string)$value);

        return $ts ? date($format, $ts) : (string)$value;
    }
}

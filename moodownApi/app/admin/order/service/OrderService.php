<?php

namespace app\admin\order\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\MembershipOrder;
use app\common\model\Order;
use app\common\model\OrderItem;
use app\common\model\PaymentOrder;
use app\api\payment\service\PaymentService;

class OrderService extends BasicService
{
    private const COMMERCE_STATUS = [
        0 => '待支付',
        1 => '已支付',
        2 => '已完成',
        3 => '已关闭',
        4 => '退款中',
        5 => '已退款',
    ];

    private const MEMBERSHIP_PAY_STATUS = [
        0 => '待支付',
        1 => '已支付',
        2 => '已退款',
        3 => '已关闭',
    ];

    /**
     * @return array{items:array,pagination:array}
     */
    public function listOrders(array $filters, int $page, int $pageSize): array
    {
        $channel = strtolower(trim((string)($filters['channel'] ?? 'all')));
        if (!in_array($channel, ['all', 'commerce', 'membership', 'payment'], true)) {
            $channel = 'all';
        }

        if ($channel === 'commerce') {
            return $this->paginateMapped(
                $this->commerceQuery($filters)->orderByDesc('id'),
                $page,
                $pageSize,
                fn (Order $o) => $this->formatCommerceListItem($o)
            );
        }

        if ($channel === 'membership') {
            return $this->paginateMapped(
                $this->membershipQuery($filters)->orderByDesc('id'),
                $page,
                $pageSize,
                fn (MembershipOrder $o) => $this->formatMembershipListItem($o)
            );
        }

        if ($channel === 'payment') {
            return $this->paginateMapped(
                $this->paymentQuery($filters)->orderByDesc('id'),
                $page,
                $pageSize,
                fn (PaymentOrder $o) => $this->formatPaymentListItem($o)
            );
        }

        // all：两边各取足够窗口后合并（后台 v1）
        $mergedFilters = $filters;
        $mergedFilters['_membership_status_map'] = true;
        $window = max($page * $pageSize, 100);
        $commerce = $this->commerceQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($window)
            ->get()
            ->map(fn (Order $o) => $this->formatCommerceListItem($o))
            ->all();
        $membership = $this->membershipQuery($mergedFilters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($window)
            ->get()
            ->map(fn (MembershipOrder $o) => $this->formatMembershipListItem($o))
            ->all();
        $payment = $this->paymentQuery($filters)
            ->orderByDesc('created_at')->orderByDesc('id')->limit($window)->get()
            ->map(fn (PaymentOrder $o) => $this->formatPaymentListItem($o))->all();

        $merged = array_merge($commerce, $membership, $payment);
        usort($merged, function ($a, $b) {
            $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
            $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
            if ($ta === $tb) {
                return ((int)$b['id']) <=> ((int)$a['id']);
            }
            return $tb <=> $ta;
        });

        $total = count($merged);
        $offset = max(0, ($page - 1) * $pageSize);
        $items = array_slice($merged, $offset, $pageSize);

        return [
            'items' => array_values($items),
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => (int)ceil($total / max(1, $pageSize)),
            ],
        ];
    }

    public function detail(int $id, string $channel): array
    {
        $channel = strtolower(trim($channel));
        if ($channel === 'commerce') {
            /** @var Order|null $order */
            $order = Order::query()
                ->with([
                    'user:id,username,nickname,email,mobile',
                    'orderItems',
                    'paymentRecords',
                ])
                ->find($id);
            if (!$order) {
                throw new BusinessException('订单不存在', 40450);
            }
            return $this->formatCommerceDetail($order);
        }

        if ($channel === 'membership') {
            /** @var MembershipOrder|null $order */
            $order = MembershipOrder::query()
                ->with([
                    'user:id,username,nickname,email,mobile',
                    'membershipLevel:id,code,name,color,duration_days,price',
                ])
                ->find($id);
            if (!$order) {
                throw new BusinessException('会员订单不存在', 40451);
            }
            return $this->formatMembershipDetail($order);
        }

        if ($channel === 'payment') {
            $order = PaymentOrder::query()->with('user:id,username,nickname,email,mobile')->find($id);
            if (!$order) throw new BusinessException('支付订单不存在', 40460);
            return $this->formatPaymentDetail($order);
        }

        throw new BusinessException('channel 须为 commerce 或 membership', 42201);
    }

    public function close(int $id, string $channel, ?string $reason = null): array
    {
        $channel = strtolower(trim($channel));
        $reason = trim((string)$reason);

        if ($channel === 'commerce') {
            /** @var Order|null $order */
            $order = Order::query()->find($id);
            if (!$order) {
                throw new BusinessException('订单不存在', 40450);
            }
            if ((int)$order->status !== 0) {
                throw new BusinessException('仅待支付订单可关闭', 42201);
            }
            $order->status = 3;
            $order->closed_at = date('Y-m-d H:i:s');
            if ($reason !== '') {
                $order->admin_remark = trim(($order->admin_remark ? $order->admin_remark . '；' : '') . '关闭：' . $reason);
            }
            $order->save();
            return $this->detail($id, 'commerce');
        }

        if ($channel === 'membership') {
            /** @var MembershipOrder|null $order */
            $order = MembershipOrder::query()->find($id);
            if (!$order) {
                throw new BusinessException('会员订单不存在', 40451);
            }
            if ((int)$order->pay_status !== 0) {
                throw new BusinessException('仅待支付会员订单可关闭', 42201);
            }
            $order->pay_status = 3;
            $order->closed_at = date('Y-m-d H:i:s');
            if ($reason !== '') {
                $order->remark = trim(($order->remark ? $order->remark . '；' : '') . '关闭：' . $reason);
            }
            $order->save();
            return $this->detail($id, 'membership');
        }

        if ($channel === 'payment') {
            $order = PaymentOrder::query()->find($id);
            if (!$order) throw new BusinessException('支付订单不存在', 40460);
            if ((int)$order->status !== 0) throw new BusinessException('仅待支付订单可关闭', 42201);
            $order->status = 2;
            $order->save();
            return $this->detail($id, 'payment');
        }

        throw new BusinessException('channel 须为 commerce 或 membership', 42201);
    }

    public function refund(int $id, string $channel, string $reason): array
    {
        $channel = strtolower(trim($channel));
        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessException('请填写退款原因', 42201);
        }

        if ($channel === 'commerce') {
            /** @var Order|null $order */
            $order = Order::query()->find($id);
            if (!$order) {
                throw new BusinessException('订单不存在', 40450);
            }
            if (!in_array((int)$order->status, [1, 2], true)) {
                throw new BusinessException('仅已支付/已完成订单可退款标记', 42201);
            }
            (new PaymentService())->refundResourceOrder($id, $reason, null);
            $order = Order::query()->find($id);
            $order->admin_remark = trim(($order->admin_remark ? $order->admin_remark . '；' : '') . '退款：' . $reason);
            $order->save();
            return $this->detail($id, 'commerce');
        }

        if ($channel === 'membership') {
            /** @var MembershipOrder|null $order */
            $order = MembershipOrder::query()->find($id);
            if (!$order) {
                throw new BusinessException('会员订单不存在', 40451);
            }
            if ((int)$order->pay_status !== 1) {
                throw new BusinessException('仅已支付会员订单可退款标记', 42201);
            }
            $order->pay_status = 2;
            $order->refunded_at = date('Y-m-d H:i:s');
            $order->remark = trim(($order->remark ? $order->remark . '；' : '') . '退款：' . $reason);
            $order->save();
            return $this->detail($id, 'membership');
        }

        if ($channel === 'payment') {
            $order = PaymentOrder::query()->find($id);
            if (!$order) throw new BusinessException('支付订单不存在', 40460);
            if ($order->business_type !== 'recharge') throw new BusinessException('目前仅支持充值订单原路退款', 42266);
            (new PaymentService())->refundRecharge($id, $reason, null);
            return $this->detail($id, 'payment');
        }

        throw new BusinessException('channel 须为 commerce 或 membership', 42201);
    }

    protected function commerceQuery(array $filters)
    {
        $query = Order::query()->with([
            'user:id,username,nickname',
            'orderItems:id,order_id,item_type,item_title,pay_amount,resource_id',
        ]);

        $this->applyKeywordFilter($query, $filters['keyword'] ?? null);

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        }
        if (!empty($filters['order_type'])) {
            $query->where('order_type', (string)$filters['order_type']);
        }
        // 资源订单无 admin_gift
        if (($filters['source'] ?? '') === 'admin_gift') {
            $query->whereRaw('1=0');
        }
        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }
        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        return $query;
    }

    protected function membershipQuery(array $filters)
    {
        $query = MembershipOrder::query()->with([
            'user:id,username,nickname',
            'membershipLevel:id,name,code',
        ]);

        $this->applyKeywordFilter($query, $filters['keyword'] ?? null, true);

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $status = (int)$filters['status'];
            // all 渠道统一用资源订单状态码：5=已退款 → 会员 pay_status=2；2/4 仅资源侧
            if (!empty($filters['_membership_status_map'])) {
                if (in_array($status, [2, 4], true)) {
                    $query->whereRaw('1=0');
                } else {
                    $query->where('pay_status', $status === 5 ? 2 : $status);
                }
            } else {
                $query->where('pay_status', $status);
            }
        }
        if (!empty($filters['order_type']) && $filters['order_type'] !== 'membership') {
            $query->whereRaw('1=0');
        }

        $source = (string)($filters['source'] ?? 'all');
        if ($source === 'admin_gift') {
            $query->where('pay_type', 'manual');
        } elseif ($source === 'purchase') {
            $query->where(function ($q) {
                $q->whereNull('pay_type')->orWhere('pay_type', '<>', 'manual');
            });
        }

        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }
        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        return $query;
    }

    protected function paymentQuery(array $filters)
    {
        $query = PaymentOrder::query()->where('business_type', 'recharge')->with('user:id,username,nickname');
        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $kw = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', $kw)->orWhere('subject', 'like', $kw)
                    ->orWhereHas('user', fn ($uq) => $uq->where('username','like',$kw)->orWhere('nickname','like',$kw));
            });
        }
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) $query->where('status', (int)$filters['status']);
        if (!empty($filters['order_type']) && !in_array($filters['order_type'], ['all','recharge','payment'], true)) $query->whereRaw('1=0');
        if (!empty($filters['created_from'])) $query->where('created_at','>=',(string)$filters['created_from'].' 00:00:00');
        if (!empty($filters['created_to'])) $query->where('created_at','<=',(string)$filters['created_to'].' 23:59:59');
        return $query;
    }

    protected function applyKeywordFilter($query, $keyword, bool $includeMembershipName = false): void
    {
        $keyword = trim((string)$keyword);
        if ($keyword === '') {
            return;
        }
        $kw = '%' . addcslashes($keyword, '%_\\') . '%';
        $query->where(function ($q) use ($kw, $includeMembershipName) {
            $q->where('order_no', 'like', $kw)
                ->orWhereHas('user', function ($uq) use ($kw) {
                    $uq->where('username', 'like', $kw)
                        ->orWhere('nickname', 'like', $kw)
                        ->orWhere('email', 'like', $kw)
                        ->orWhere('mobile', 'like', $kw);
                });
            if ($includeMembershipName) {
                $q->orWhere('membership_name', 'like', $kw);
            }
        });
    }

    /**
     * @param callable $mapper
     * @return array{items:array,pagination:array}
     */
    protected function paginateMapped($query, int $page, int $pageSize, callable $mapper): array
    {
        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            $items[] = $mapper($row);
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

    protected function formatCommerceListItem(Order $order): array
    {
        $items = $order->relationLoaded('orderItems') ? $order->orderItems : collect();
        $title = $items->pluck('item_title')->filter()->take(2)->implode('、');
        if ($title === '') {
            $title = $order->order_type ?: '资源订单';
        }

        return [
            'id' => (int)$order->id,
            'channel' => 'commerce',
            'order_no' => (string)$order->order_no,
            'order_type' => (string)$order->order_type,
            'user_id' => (int)$order->user_id,
            'user' => $this->formatUserBrief($order->user),
            'title' => $title,
            'pay_amount' => (float)$order->pay_amount,
            'original_amount' => (float)$order->original_amount,
            'status' => (int)$order->status,
            'status_label' => self::COMMERCE_STATUS[(int)$order->status] ?? '未知',
            'payment_status' => (int)$order->payment_status,
            'payment_status_label' => $this->commercePaymentLabel((int)$order->payment_status),
            'pay_type' => '',
            'source' => 'purchase',
            'source_label' => '用户购买',
            'paid_at' => $this->formatTime($order->paid_at),
            'created_at' => $this->formatTime($order->created_at),
            'remark' => (string)($order->admin_remark ?: $order->remark ?: ''),
        ];
    }

    protected function formatMembershipListItem(MembershipOrder $order): array
    {
        $isGift = (string)$order->pay_type === 'manual';
        return [
            'id' => (int)$order->id,
            'channel' => 'membership',
            'order_no' => (string)$order->order_no,
            'order_type' => 'membership',
            'user_id' => (int)$order->user_id,
            'user' => $this->formatUserBrief($order->user),
            'title' => (string)($order->membership_name ?: '会员'),
            'pay_amount' => (float)$order->pay_amount,
            'original_amount' => (float)$order->original_amount,
            'status' => (int)$order->pay_status,
            'status_label' => self::MEMBERSHIP_PAY_STATUS[(int)$order->pay_status] ?? '未知',
            'payment_status' => (int)$order->pay_status,
            'payment_status_label' => self::MEMBERSHIP_PAY_STATUS[(int)$order->pay_status] ?? '未知',
            'pay_type' => (string)($order->pay_type ?: ''),
            'source' => $isGift ? 'admin_gift' : 'purchase',
            'source_label' => $isGift ? '管理员赠送' : '用户购买',
            'paid_at' => $this->formatTime($order->paid_at),
            'created_at' => $this->formatTime($order->created_at),
            'remark' => (string)($order->remark ?: ''),
            'duration_days' => (int)$order->duration_days,
        ];
    }

    protected function formatPaymentListItem(PaymentOrder $order): array
    {
        $labels = [0=>'待支付',1=>'已支付',2=>'已关闭',3=>'已退款',4=>'退款处理中'];
        return [
            'id'=>(int)$order->id,'channel'=>'payment','order_no'=>(string)$order->order_no,
            'order_type'=>(string)$order->business_type,'user_id'=>(int)$order->user_id,
            'user'=>$this->formatUserBrief($order->user),'title'=>(string)$order->subject,
            'pay_amount'=>(float)$order->amount,'original_amount'=>(float)$order->amount,
            'status'=>(int)$order->status,'status_label'=>$labels[(int)$order->status] ?? '未知',
            'payment_status'=>(int)$order->status,'payment_status_label'=>$labels[(int)$order->status] ?? '未知',
            'pay_type'=>(string)$order->channel,'source'=>'purchase','source_label'=>'用户支付',
            'paid_at'=>$this->formatTime($order->paid_at),'created_at'=>$this->formatTime($order->created_at),'remark'=>'',
        ];
    }

    protected function formatPaymentDetail(PaymentOrder $order): array
    {
        $base = $this->formatPaymentListItem($order);
        $refund = (array)(($order->callback_data ?: [])['refund'] ?? []);
        $base['gateway_transaction_id'] = (string)($order->gateway_transaction_id ?: '');
        $base['refunded_at'] = $refund['refunded_at'] ?? null;
        $base['remark'] = (string)($refund['reason'] ?? '');
        $base['items'] = [['item_type'=>$order->business_type,'item_title'=>$order->subject,'quantity'=>1,'pay_amount'=>(float)$order->amount]];
        return $base;
    }

    protected function formatCommerceDetail(Order $order): array
    {
        $base = $this->formatCommerceListItem($order);
        $base['discount_amount'] = (float)$order->discount_amount;
        $base['refunded_amount'] = (float)$order->refunded_amount;
        $base['currency'] = (string)($order->currency ?: 'CNY');
        $base['user_remark'] = (string)($order->remark ?: '');
        $base['admin_remark'] = (string)($order->admin_remark ?: '');
        $base['expired_at'] = $this->formatTime($order->expired_at);
        $base['completed_at'] = $this->formatTime($order->completed_at);
        $base['closed_at'] = $this->formatTime($order->closed_at);
        $base['items'] = $order->orderItems->map(function (OrderItem $item) {
            return [
                'id' => (int)$item->id,
                'item_type' => (string)$item->item_type,
                'resource_id' => $item->resource_id ? (int)$item->resource_id : null,
                'target_id' => $item->target_id ? (int)$item->target_id : null,
                'item_title' => (string)$item->item_title,
                'version_name' => (string)($item->version_name ?: ''),
                'unit_price' => (float)$item->unit_price,
                'quantity' => (int)$item->quantity,
                'pay_amount' => (float)$item->pay_amount,
            ];
        })->values()->all();
        $base['payments'] = $order->paymentRecords->map(function ($p) {
            return [
                'id' => (int)$p->id,
                'payment_no' => (string)($p->payment_no ?? ''),
                'provider' => (string)($p->provider ?? ''),
                'amount' => (float)($p->amount ?? 0),
                'status' => (int)($p->status ?? 0),
                'paid_at' => $this->formatTime($p->paid_at ?? null),
            ];
        })->values()->all();
        return $base;
    }

    protected function formatMembershipDetail(MembershipOrder $order): array
    {
        $base = $this->formatMembershipListItem($order);
        $base['discount_amount'] = (float)$order->discount_amount;
        $base['transaction_id'] = (string)($order->transaction_id ?: '');
        $base['closed_at'] = $this->formatTime($order->closed_at);
        $base['refunded_at'] = $this->formatTime($order->refunded_at);
        $base['membership_level'] = $order->membershipLevel ? [
            'id' => (int)$order->membershipLevel->id,
            'code' => (string)$order->membershipLevel->code,
            'name' => (string)$order->membershipLevel->name,
            'color' => (string)($order->membershipLevel->color ?? ''),
            'duration_days' => (int)$order->membershipLevel->duration_days,
            'price' => (float)$order->membershipLevel->price,
        ] : null;
        $base['items'] = [[
            'item_type' => 'membership',
            'item_title' => (string)$order->membership_name,
            'duration_days' => (int)$order->duration_days,
            'unit_price' => (float)$order->original_amount,
            'quantity' => 1,
            'pay_amount' => (float)$order->pay_amount,
        ]];
        return $base;
    }

    protected function formatUserBrief($user): ?array
    {
        if (!$user) {
            return null;
        }
        return [
            'id' => (int)$user->id,
            'username' => (string)$user->username,
            'nickname' => (string)($user->nickname ?? ''),
            'email' => (string)($user->email ?? ''),
            'mobile' => (string)($user->mobile ?? ''),
        ];
    }

    protected function commercePaymentLabel(int $status): string
    {
        return match ($status) {
            0 => '未支付',
            1 => '支付中',
            2 => '已支付',
            3 => '支付失败',
            4 => '已退款',
            5 => '部分退款',
            default => '未知',
        };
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

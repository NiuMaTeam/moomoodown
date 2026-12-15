<?php

namespace app\common\model;

use support\Model;

/**
 * mo_membership_orders
 *
 * @property int|null $id 订单ID
 * @property string|null $order_no 会员订单号
 * @property int|null $user_id 用户ID
 * @property int|null $membership_level_id 购买的会员等级ID
 * @property string|null $membership_name 会员名称快照
 * @property int|null $duration_days 购买有效天数快照
 * @property float|null $original_amount 原始金额
 * @property float|null $discount_amount 优惠金额
 * @property float|null $pay_amount 实付金额
 * @property string|null $pay_type 支付方式：wechat、alipay、balance、manual
 * @property int|null $pay_status 支付状态：0待支付，1已支付，2已退款，3已关闭
 * @property string|null $transaction_id 第三方支付流水号
 * @property string|null $paid_at 支付时间
 * @property string|null $closed_at 关闭时间
 * @property string|null $refunded_at 退款时间
 * @property string|null $remark 订单备注
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\MembershipLevel|null $membershipLevel
 * @property-read \app\common\model\User|null $user
 */
class MembershipOrder extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'membership_orders';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    protected $guarded = [];

    protected $casts = [
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'closed_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function membershipLevel()
    {
        return $this->belongsTo(MembershipLevel::class, 'membership_level_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_orders
 *
 * @property int|null $id 订单ID
 * @property string|null $order_no 订单号
 * @property int|null $user_id 购买用户ID
 * @property string|null $order_type 订单类型：resource、chapter、collection等
 * @property int|null $status 订单状态：0待支付，1已支付，2已完成，3已关闭，4退款中，5已退款
 * @property int|null $payment_status 支付状态：0未支付，1支付中，2已支付，3支付失败，4已退款，5部分退款
 * @property float|null $original_amount 商品原始总金额
 * @property float|null $discount_amount 优惠总金额
 * @property float|null $points_deduction_amount 积分抵扣金额
 * @property float|null $balance_paid_amount 余额支付金额
 * @property float|null $online_paid_amount 在线支付金额
 * @property float|null $pay_amount 订单最终应付金额
 * @property float|null $refunded_amount 累计退款金额
 * @property string|null $currency 币种
 * @property string|null $client_ip 下单IP
 * @property string|null $user_agent 下单设备User-Agent
 * @property string|null $remark 用户订单备注
 * @property string|null $admin_remark 后台订单备注
 * @property string|null $expired_at 订单支付过期时间
 * @property string|null $paid_at 支付完成时间
 * @property string|null $completed_at 订单完成时间
 * @property string|null $closed_at 订单关闭时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\OrderItem> $orderItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\PaymentRecord> $paymentRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\RefundRecord> $refundRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserChapterEntitlement> $userChapterEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserResourceEntitlement> $userResourceEntitlements
 */
class Order extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orders';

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
        'points_deduction_amount' => 'decimal:2',
        'balance_paid_amount' => 'decimal:2',
        'online_paid_amount' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'expired_at' => 'datetime',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function paymentRecords()
    {
        return $this->hasMany(PaymentRecord::class, 'order_id', 'id');
    }

    public function refundRecords()
    {
        return $this->hasMany(RefundRecord::class, 'order_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function userChapterEntitlements()
    {
        return $this->hasMany(UserChapterEntitlement::class, 'order_id', 'id');
    }

    public function userResourceEntitlements()
    {
        return $this->hasMany(UserResourceEntitlement::class, 'order_id', 'id');
    }
}

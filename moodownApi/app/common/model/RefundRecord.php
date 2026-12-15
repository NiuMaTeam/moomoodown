<?php

namespace app\common\model;

use support\Model;

/**
 * mo_refund_records
 *
 * @property int|null $id 退款记录ID
 * @property string|null $refund_no 站内退款单号
 * @property int|null $order_id 订单ID
 * @property int|null $order_item_id 退款订单明细ID
 * @property int|null $payment_record_id 原支付流水ID
 * @property int|null $user_id 退款用户ID
 * @property string|null $refund_type 退款类型：full、partial
 * @property string|null $refund_channel 退款渠道：alipay、wechat、balance、manual
 * @property float|null $refund_amount 申请退款金额
 * @property float|null $actual_refund_amount 实际退款金额
 * @property int|null $status 状态：0待处理，1处理中，2退款成功，3退款失败，4已拒绝，5已取消
 * @property string|null $reason 用户退款原因
 * @property string|null $admin_remark 管理员处理备注
 * @property string|null $gateway_refund_id 第三方退款流水号
 * @property array|null $gateway_response 第三方退款响应
 * @property int|null $processed_by 处理管理员ID
 * @property string|null $applied_at 申请时间
 * @property string|null $processed_at 处理时间
 * @property string|null $completed_at 退款完成时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Order|null $order
 * @property-read \app\common\model\OrderItem|null $orderItem
 * @property-read \app\common\model\PaymentRecord|null $paymentRecord
 * @property-read \app\common\model\AdminUser|null $processedBy
 * @property-read \app\common\model\User|null $user
 */
class RefundRecord extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'refund_records';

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
        'refund_amount' => 'decimal:2',
        'actual_refund_amount' => 'decimal:2',
        'gateway_response' => 'array',
        'applied_at' => 'datetime',
        'processed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id', 'id');
    }

    public function paymentRecord()
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id', 'id');
    }

    public function processedBy()
    {
        return $this->belongsTo(AdminUser::class, 'processed_by', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

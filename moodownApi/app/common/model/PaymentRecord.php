<?php

namespace app\common\model;

use support\Model;

/**
 * mo_payment_records
 *
 * @property int|null $id 支付记录ID
 * @property string|null $payment_no 站内支付流水号
 * @property int|null $order_id 订单ID
 * @property int|null $user_id 支付用户ID
 * @property string|null $payment_channel 支付渠道：alipay、wechat、balance、points、manual
 * @property string|null $payment_method 具体支付产品：wap、web、native、jsapi等
 * @property float|null $amount 支付金额
 * @property string|null $currency 币种
 * @property int|null $status 状态：0待支付，1处理中，2成功，3失败，4关闭，5已退款，6部分退款
 * @property string|null $gateway_transaction_id 第三方支付交易号
 * @property string|null $gateway_buyer_id 第三方支付用户标识
 * @property array|null $request_data 支付请求摘要
 * @property array|null $callback_data 支付回调数据
 * @property string|null $failure_reason 支付失败原因
 * @property string|null $client_ip 支付请求IP
 * @property string|null $paid_at 支付成功时间
 * @property string|null $expired_at 支付过期时间
 * @property string|null $closed_at 支付关闭时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Order|null $order
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\RefundRecord> $refundRecords
 */
class PaymentRecord extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'payment_records';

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
        'amount' => 'decimal:2',
        'request_data' => 'array',
        'callback_data' => 'array',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function refundRecords()
    {
        return $this->hasMany(RefundRecord::class, 'payment_record_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

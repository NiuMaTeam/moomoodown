<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_wallet_logs
 *
 * @property int|null $id 流水ID
 * @property int|null $user_id 用户ID
 * @property int|null $wallet_id 钱包ID
 * @property string|null $transaction_no 钱包流水号
 * @property string|null $business_type 业务类型：recharge、purchase、refund、reward、withdraw、admin_adjust
 * @property string|null $business_id 关联业务ID或订单号
 * @property int|null $change_type 变动方向：1增加，2减少，3冻结，4解冻
 * @property float|null $amount 变动金额
 * @property float|null $balance_before 变动前可用余额
 * @property float|null $balance_after 变动后可用余额
 * @property float|null $frozen_before 变动前冻结余额
 * @property float|null $frozen_after 变动后冻结余额
 * @property string|null $remark 流水说明
 * @property string|null $operator_type 操作来源：system、user、admin
 * @property int|null $operator_id 操作人ID
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\User|null $user
 * @property-read \app\common\model\UserWallet|null $wallet
 */
class UserWalletLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_wallet_logs';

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

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'frozen_before' => 'decimal:2',
        'frozen_after' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function wallet()
    {
        return $this->belongsTo(UserWallet::class, 'wallet_id', 'id');
    }
}

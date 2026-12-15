<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_wallets
 *
 * @property int|null $id 钱包ID
 * @property int|null $user_id 用户ID
 * @property float|null $balance 可用余额
 * @property float|null $frozen_balance 冻结余额
 * @property float|null $total_recharged 累计充值
 * @property float|null $total_consumed 累计消费
 * @property float|null $total_refunded 累计退款
 * @property int|null $status 钱包状态：0冻结，1正常
 * @property int|null $version 乐观锁版本号
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserWalletLog> $walletUserWalletLogs
 */
class UserWallet extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_wallets';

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
        'balance' => 'decimal:2',
        'frozen_balance' => 'decimal:2',
        'total_recharged' => 'decimal:2',
        'total_consumed' => 'decimal:2',
        'total_refunded' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function walletUserWalletLogs()
    {
        return $this->hasMany(UserWalletLog::class, 'wallet_id', 'id');
    }
}

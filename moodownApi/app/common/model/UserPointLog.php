<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_point_logs
 *
 * @property int|null $id 积分流水ID
 * @property int|null $user_id 用户ID
 * @property int|null $account_id 积分账户ID
 * @property string|null $transaction_no 积分流水号
 * @property string|null $business_type 业务类型：register、signin、purchase、refund、exchange、admin_adjust
 * @property string|null $business_id 关联业务ID
 * @property int|null $change_type 变动方向：1增加，2减少，3冻结，4解冻
 * @property int|null $points 变动积分
 * @property int|null $points_before 变动前可用积分
 * @property int|null $points_after 变动后可用积分
 * @property int|null $frozen_before 变动前冻结积分
 * @property int|null $frozen_after 变动后冻结积分
 * @property string|null $remark 流水说明
 * @property string|null $operator_type 操作来源：system、user、admin
 * @property int|null $operator_id 操作人ID
 * @property string|null $expires_at 积分过期时间
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\UserPointAccount|null $account
 * @property-read \app\common\model\User|null $user
 */
class UserPointLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_point_logs';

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
        'expires_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(UserPointAccount::class, 'account_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_point_accounts
 *
 * @property int|null $id 积分账户ID
 * @property int|null $user_id 用户ID
 * @property int|null $points 可用积分
 * @property int|null $frozen_points 冻结积分
 * @property int|null $total_earned 累计获得积分
 * @property int|null $total_spent 累计使用积分
 * @property int|null $status 账户状态：0冻结，1正常
 * @property int|null $version 乐观锁版本号
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserPointLog> $accountUserPointLogs
 */
class UserPointAccount extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_point_accounts';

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

    public function accountUserPointLogs()
    {
        return $this->hasMany(UserPointLog::class, 'account_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

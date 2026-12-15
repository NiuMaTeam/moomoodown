<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_sign_ins
 *
 * @property int|null $id 签到记录ID
 * @property int|null $user_id 用户ID
 * @property string|null $sign_date 签到日期
 * @property int|null $consecutive_days 连续签到天数
 * @property int|null $base_points 基础签到积分
 * @property int|null $bonus_points 连续签到奖励积分
 * @property int|null $membership_points 会员额外积分
 * @property int|null $total_points 本次总积分
 * @property int|null $experience 本次获得经验值
 * @property string|null $ip_address 签到IP
 * @property string|null $created_at 签到时间
 * @property-read \app\common\model\User|null $user
 */
class UserSignIn extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_sign_ins';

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
        'sign_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

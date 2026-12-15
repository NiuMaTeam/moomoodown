<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_memberships
 *
 * @property int|null $id 用户会员记录ID
 * @property int|null $user_id 用户ID
 * @property int|null $membership_level_id 会员等级ID
 * @property string|null $source 来源：purchase、exchange、gift、admin
 * @property string|null $source_id 来源订单或兑换记录ID
 * @property string|null $started_at 会员开始时间
 * @property string|null $expires_at 会员到期时间，永久会员为空
 * @property int|null $status 状态：0未生效，1生效中，2已过期，3已取消
 * @property int|null $auto_renew 是否自动续费：0否，1是
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\MembershipLevel|null $membershipLevel
 * @property-read \app\common\model\User|null $user
 */
class UserMembership extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_memberships';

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
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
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

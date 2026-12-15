<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_growth_accounts
 *
 * @property int|null $id 成长账户ID
 * @property int|null $user_id 用户ID
 * @property int|null $level_id 当前等级ID
 * @property int|null $experience 当前累计经验值
 * @property int|null $total_earned 累计获得经验值
 * @property int|null $version 乐观锁版本号
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\UserLevel|null $level
 * @property-read \app\common\model\User|null $user
 */
class UserGrowthAccount extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_growth_accounts';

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

    public function level()
    {
        return $this->belongsTo(UserLevel::class, 'level_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

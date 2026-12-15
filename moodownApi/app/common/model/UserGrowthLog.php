<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_growth_logs
 *
 * @property int|null $id 经验流水ID
 * @property int|null $user_id 用户ID
 * @property string|null $transaction_no 经验流水号
 * @property string|null $business_type 业务类型：register、signin、comment、publish、purchase、admin_adjust
 * @property string|null $business_id 关联业务ID
 * @property int|null $change_type 变动方向：1增加，2减少
 * @property int|null $experience 变动经验值
 * @property int|null $experience_before 变动前经验值
 * @property int|null $experience_after 变动后经验值
 * @property string|null $remark 流水说明
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\User|null $user
 */
class UserGrowthLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_growth_logs';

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

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

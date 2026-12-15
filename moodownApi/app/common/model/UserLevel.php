<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_levels
 *
 * @property int|null $id 等级ID
 * @property int|null $level 等级数值
 * @property string|null $name 等级名称
 * @property int|null $icon_file_id
 * @property string|null $color 等级颜色
 * @property int|null $min_experience 该等级最低经验值
 * @property int|null $max_experience 该等级最高经验值，最高等级为空
 * @property array|null $benefits 等级权益配置
 * @property string|null $description 等级说明
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $iconFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserGrowthAccount> $levelUserGrowthAccounts
 */
class UserLevel extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_levels';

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
        'benefits' => 'array',
    ];

    public function iconFile()
    {
        return $this->belongsTo(File::class, 'icon_file_id', 'id');
    }

    public function levelUserGrowthAccounts()
    {
        return $this->hasMany(UserGrowthAccount::class, 'level_id', 'id');
    }
}

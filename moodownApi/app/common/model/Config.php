<?php

namespace app\common\model;

use support\Model;

/**
 * mo_config
 *
 * @property int|null $id 配置ID
 * @property string|null $group 配置分组：site、user、upload、mail、payment、resource、security、theme
 * @property string|null $key 配置键
 * @property string|null $value 配置值
 * @property string|null $type 值类型：string、integer、decimal、boolean、json、array
 * @property string|null $name 配置名称
 * @property string|null $description 配置说明
 * @property array|null $options 后台表单可选项
 * @property array|null $rules 后台表单验证规则
 * @property int|null $is_public 是否允许前台公开读取：0否，1是
 * @property int|null $autoload 是否启动时加载到缓存：0否，1是
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property int|null $updated_by 最后修改管理员ID
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $updatedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ConfigLog> $configLogs
 */
class Config extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'config';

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
        'options' => 'array',
        'rules' => 'array',
    ];

    public function configLogs()
    {
        return $this->hasMany(ConfigLog::class, 'config_id', 'id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(AdminUser::class, 'updated_by', 'id');
    }
}

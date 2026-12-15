<?php

namespace app\common\model;

use support\Model;

/**
 * mo_config_logs
 *
 * @property int|null $id 配置日志ID
 * @property int|null $config_id 配置ID
 * @property int|null $admin_id 修改管理员ID
 * @property string|null $config_key 配置键快照
 * @property string|null $old_value 修改前配置值
 * @property string|null $new_value 修改后配置值
 * @property string|null $description 修改说明
 * @property string|null $ip_address 修改操作IP
 * @property string|null $created_at 修改时间
 * @property-read \app\common\model\AdminUser|null $admin
 * @property-read \app\common\model\Config|null $config
 */
class ConfigLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'config_logs';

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

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }

    public function config()
    {
        return $this->belongsTo(Config::class, 'config_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_admin_login_logs
 *
 * @property int|null $id 日志ID
 * @property int|null $admin_id 管理员ID
 * @property string|null $username 尝试登录的用户名
 * @property string|null $login_type 登录方式：password、token等
 * @property int|null $status 登录结果：0失败，1成功
 * @property string|null $failure_reason 失败原因
 * @property string|null $ip_address 登录IP
 * @property string|null $user_agent 浏览器User-Agent
 * @property string|null $device 设备信息
 * @property string|null $browser 浏览器
 * @property string|null $operating_system 操作系统
 * @property string|null $created_at 登录时间
 * @property-read \app\common\model\AdminUser|null $admin
 */
class AdminLoginLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'admin_login_logs';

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
}

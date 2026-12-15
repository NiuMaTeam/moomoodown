<?php

namespace app\common\model;

use support\Model;

/**
 * mo_admin_sessions
 *
 * @property int|null $id 管理员会话ID
 * @property int|null $admin_id 管理员ID
 * @property int|null $user_id 统一用户ID
 * @property string|null $token_id 访问令牌唯一标识，对应JWT中的jti
 * @property string|null $refresh_token_hash 刷新令牌哈希值，不保存明文令牌
 * @property string|null $device_id 客户端设备唯一标识
 * @property string|null $device_name 设备名称
 * @property string|null $browser 浏览器名称
 * @property string|null $operating_system 操作系统名称
 * @property string|null $ip_address 登录IP地址
 * @property string|null $user_agent 浏览器User-Agent
 * @property string|null $last_active_at 最后活跃时间
 * @property string|null $expires_at 刷新令牌过期时间
 * @property string|null $revoked_at 会话撤销时间
 * @property string|null $revoke_reason 撤销原因
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $admin
 */
class AdminSession extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'admin_sessions';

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
        'last_active_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

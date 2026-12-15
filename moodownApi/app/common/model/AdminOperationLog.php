<?php

namespace app\common\model;

use support\Model;

/**
 * mo_admin_operation_logs
 *
 * @property int|null $id 操作日志ID
 * @property int|null $admin_id 操作管理员ID
 * @property string|null $module 操作模块：resource、user、order、config等
 * @property string|null $action 操作动作：create、update、delete、approve、refund等
 * @property string|null $description 操作说明
 * @property string|null $target_type 操作对象类型
 * @property string|null $target_id 操作对象ID
 * @property string|null $request_method HTTP请求方法
 * @property string|null $request_path 请求路径
 * @property array|null $request_data 脱敏后的请求参数，密码和密钥不可写入
 * @property int|null $response_code 接口响应状态码
 * @property int|null $is_success 操作是否成功：0失败，1成功
 * @property string|null $error_message 错误信息
 * @property string|null $ip_address 操作IP地址
 * @property string|null $user_agent 浏览器User-Agent
 * @property string|null $created_at 操作时间
 * @property-read \app\common\model\AdminUser|null $admin
 */
class AdminOperationLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'admin_operation_logs';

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
        'request_data' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }
}

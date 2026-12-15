<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_audit_logs
 *
 * @property int|null $id 审核日志ID
 * @property int|null $resource_id 资源ID
 * @property int|null $admin_id 审核管理员ID
 * @property string|null $action 审核动作：submit、approve、reject、offline、restore
 * @property int|null $before_status 操作前资源状态
 * @property int|null $after_status 操作后资源状态
 * @property string|null $reason 审核说明或拒绝原因
 * @property array|null $snapshot 审核时资源关键信息快照
 * @property string|null $ip_address 审核操作IP
 * @property string|null $created_at 审核时间
 * @property-read \app\common\model\AdminUser|null $admin
 * @property-read \app\common\model\Resource|null $resource
 */
class ResourceAuditLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_audit_logs';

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
        'snapshot' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }
}

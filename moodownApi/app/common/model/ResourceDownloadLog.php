<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_download_logs
 *
 * @property int|null $id 下载日志ID
 * @property string|null $download_no 下载请求编号
 * @property int|null $user_id 下载用户ID
 * @property int|null $resource_id 资源ID
 * @property int|null $resource_version_id 下载资源版本ID
 * @property int|null $entitlement_id 使用的资源授权ID
 * @property int|null $resource_file_relation_id 下载的内部资源文件关系ID
 * @property int|null $download_link_id 使用的外部网盘链接ID
 * @property string|null $download_type 下载类型：file、external_link、preview
 * @property int|null $status 状态：0失败，1成功，2拒绝，3链接失效
 * @property string|null $failure_reason 下载失败或拒绝原因
 * @property string|null $ip_address 下载IP
 * @property string|null $user_agent 下载设备User-Agent
 * @property string|null $referer 请求来源页面
 * @property string|null $created_at 下载时间
 * @property-read \app\common\model\ResourceDownloadLink|null $downloadLink
 * @property-read \app\common\model\UserResourceEntitlement|null $entitlement
 * @property-read \app\common\model\ResourceFileRelation|null $resourceFileRelation
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\ResourceVersion|null $resourceVersion
 * @property-read \app\common\model\User|null $user
 */
class ResourceDownloadLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_download_logs';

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

    public function downloadLink()
    {
        return $this->belongsTo(ResourceDownloadLink::class, 'download_link_id', 'id');
    }

    public function entitlement()
    {
        return $this->belongsTo(UserResourceEntitlement::class, 'entitlement_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function resourceFileRelation()
    {
        return $this->belongsTo(ResourceFileRelation::class, 'resource_file_relation_id', 'id');
    }

    public function resourceVersion()
    {
        return $this->belongsTo(ResourceVersion::class, 'resource_version_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

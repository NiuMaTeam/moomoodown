<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_resource_versions
 *
 * @property int|null $id 资源版本ID
 * @property int|null $resource_id 资源ID
 * @property string|null $version_no 版本号
 * @property string|null $version_name 版本名称
 * @property string|null $description 版本说明
 * @property string|null $changelog 版本更新日志
 * @property int|null $file_size 该版本文件总大小
 * @property int|null $is_current 是否当前版本：0否，1是
 * @property int|null $status 状态：0禁用，1启用
 * @property string|null $published_at 版本发布时间
 * @property int|null $created_by 创建管理员ID
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\AdminUser|null $createdBy
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\OrderItem> $orderItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLink> $versionResourceDownloadLinks
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLog> $resourceDownloadLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileDirectory> $versionResourceFileDirectories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileRelation> $versionResourceFileRelations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceImage> $versionResourceImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserResourceEntitlement> $userResourceEntitlements
 */
class ResourceVersion extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_versions';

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
        'published_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(AdminUser::class, 'created_by', 'id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'resource_version_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function resourceDownloadLogs()
    {
        return $this->hasMany(ResourceDownloadLog::class, 'resource_version_id', 'id');
    }

    public function userResourceEntitlements()
    {
        return $this->hasMany(UserResourceEntitlement::class, 'resource_version_id', 'id');
    }

    public function versionResourceDownloadLinks()
    {
        return $this->hasMany(ResourceDownloadLink::class, 'version_id', 'id');
    }

    public function versionResourceFileDirectories()
    {
        return $this->hasMany(ResourceFileDirectory::class, 'version_id', 'id');
    }

    public function versionResourceFileRelations()
    {
        return $this->hasMany(ResourceFileRelation::class, 'version_id', 'id');
    }

    public function versionResourceImages()
    {
        return $this->hasMany(ResourceImage::class, 'version_id', 'id');
    }
}

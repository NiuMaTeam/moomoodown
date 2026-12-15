<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_resource_file_relations
 *
 * @property int|null $id 文件ID
 * @property int|null $resource_id 资源ID
 * @property int|null $version_id 所属资源版本ID
 * @property int|null $file_id
 * @property string|null $file_type 文件类型：archive、document、image、video、audio、other
 * @property string|null $download_name 下载时显示的文件名
 * @property int|null $download_count 下载次数
 * @property int|null $is_primary 是否主下载文件：0否，1是
 * @property int|null $status 状态：0禁用，1正常
 * @property array|null $metadata 文件扩展信息
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $file
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\ResourceVersion|null $version
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLog> $resourceDownloadLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileDirectory> $resourceFileResourceFileDirectories
 */
class ResourceFileRelation extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_file_relations';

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
        'metadata' => 'array',
    ];

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function resourceDownloadLogs()
    {
        return $this->hasMany(ResourceDownloadLog::class, 'resource_file_relation_id', 'id');
    }

    public function resourceFileResourceFileDirectories()
    {
        return $this->hasMany(ResourceFileDirectory::class, 'resource_file_id', 'id');
    }

    public function version()
    {
        return $this->belongsTo(ResourceVersion::class, 'version_id', 'id');
    }
}

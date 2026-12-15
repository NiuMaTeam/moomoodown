<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_resource_download_links
 *
 * @property int|null $id 下载链接ID
 * @property int|null $resource_id 资源ID
 * @property int|null $version_id 资源版本ID
 * @property string|null $provider 下载平台：baidu、quark、aliyun、lanzou、onedrive、custom
 * @property string|null $name 链接名称
 * @property string|null $url 下载链接
 * @property string|null $access_code 提取码
 * @property string|null $decompression_password 解压密码
 * @property int|null $sort 排序值
 * @property int|null $status 状态：0失效，1正常
 * @property int|null $download_count 点击下载次数
 * @property string|null $checked_at 最后检测时间
 * @property string|null $expired_at 链接失效时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\ResourceVersion|null $version
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLog> $downloadLinkResourceDownloadLogs
 */
class ResourceDownloadLink extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_download_links';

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
        'checked_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    public function downloadLinkResourceDownloadLogs()
    {
        return $this->hasMany(ResourceDownloadLog::class, 'download_link_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function version()
    {
        return $this->belongsTo(ResourceVersion::class, 'version_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_tags
 *
 * @property int|null $id 标签ID
 * @property string|null $name 标签名称
 * @property string|null $slug 标签路由标识
 * @property string|null $color 标签颜色
 * @property int|null $icon_file_id
 * @property string|null $description 标签说明
 * @property int|null $resource_count 资源数量缓存
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $iconFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceTag> $resourceTags
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $resources
 */
class Tag extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tags';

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

    public function iconFile()
    {
        return $this->belongsTo(File::class, 'icon_file_id', 'id');
    }

    public function resourceTags()
    {
        return $this->hasMany(ResourceTag::class, 'tag_id', 'id');
    }

    public function resources()
    {
        return $this->belongsToMany(Resource::class, 'resource_tags', 'tag_id', 'resource_id');
    }
}

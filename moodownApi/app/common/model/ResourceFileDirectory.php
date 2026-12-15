<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_file_directories
 *
 * @property int|null $id 目录节点ID
 * @property int|null $resource_id 资源ID
 * @property int|null $version_id 资源版本ID
 * @property int|null $resource_file_id 来源压缩包文件ID
 * @property int|null $parent_id 父目录节点ID
 * @property string|null $node_type 节点类型：directory、file
 * @property string|null $name 文件或目录名称
 * @property string|null $relative_path 压缩包内相对路径
 * @property string|null $extension 文件扩展名
 * @property int|null $file_size 文件大小
 * @property int|null $depth 目录深度
 * @property int|null $sort 排序值
 * @property int|null $is_hidden 是否隐藏：0否，1是
 * @property array|null $metadata 目录节点扩展信息
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\ResourceFileDirectory|null $parent
 * @property-read \app\common\model\ResourceFileRelation|null $resourceFile
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\ResourceVersion|null $version
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileDirectory> $children
 */
class ResourceFileDirectory extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_file_directories';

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
        'metadata' => 'array',
    ];

    public function children()
    {
        return $this->hasMany(ResourceFileDirectory::class, 'parent_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(ResourceFileDirectory::class, 'parent_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function resourceFile()
    {
        return $this->belongsTo(ResourceFileRelation::class, 'resource_file_id', 'id');
    }

    public function version()
    {
        return $this->belongsTo(ResourceVersion::class, 'version_id', 'id');
    }
}

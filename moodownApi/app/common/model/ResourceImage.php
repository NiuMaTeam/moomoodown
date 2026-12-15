<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_images
 *
 * @property int|null $id 图片ID
 * @property int|null $resource_id 资源ID
 * @property int|null $version_id 所属资源版本ID
 * @property int|null $file_id
 * @property int|null $thumbnail_file_id
 * @property string|null $image_type 图片类型：cover、banner、screenshot、gallery、content
 * @property string|null $title 图片标题
 * @property string|null $alt_text 图片替代文本
 * @property int|null $is_cover 是否主封面：0否，1是
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $file
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\File|null $thumbnailFile
 * @property-read \app\common\model\ResourceVersion|null $version
 */
class ResourceImage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_images';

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

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function thumbnailFile()
    {
        return $this->belongsTo(File::class, 'thumbnail_file_id', 'id');
    }

    public function version()
    {
        return $this->belongsTo(ResourceVersion::class, 'version_id', 'id');
    }
}

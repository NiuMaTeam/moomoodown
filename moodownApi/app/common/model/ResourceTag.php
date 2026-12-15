<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_tags
 *
 * @property int|null $id 关联ID
 * @property int|null $resource_id 资源ID
 * @property int|null $tag_id 标签ID
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\Tag|null $tag
 */
class ResourceTag extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_tags';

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

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function tag()
    {
        return $this->belongsTo(Tag::class, 'tag_id', 'id');
    }
}

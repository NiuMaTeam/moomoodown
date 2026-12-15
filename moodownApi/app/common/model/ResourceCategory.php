<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_categories
 *
 * @property int|null $id 关联ID
 * @property int|null $resource_id 资源ID
 * @property int|null $category_id 分类ID
 * @property int|null $is_primary 是否主分类：0否，1是
 * @property int|null $sort 分类内排序值
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\Category|null $category
 * @property-read \app\common\model\Resource|null $resource
 */
class ResourceCategory extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_categories';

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

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }
}

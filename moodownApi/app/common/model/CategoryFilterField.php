<?php

namespace app\common\model;

use support\Model;

/**
 * mo_category_filter_fields
 *
 * @property int|null $id 筛选字段ID
 * @property int|null $category_id 分类ID
 * @property string|null $field_key 筛选字段标识
 * @property string|null $field_name 筛选字段名称
 * @property string|null $field_type 字段类型：select、multiple、switch、range、date、keyword
 * @property string|null $data_source 数据来源：options、tags、categories、api
 * @property array|null $options 静态选项配置
 * @property array|null $default_value 默认值
 * @property string|null $query_field 实际查询字段
 * @property int|null $is_required 是否必选：0否，1是
 * @property int|null $is_collapsed 默认是否折叠：0否，1是
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Category|null $category
 */
class CategoryFilterField extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category_filter_fields';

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
        'options' => 'array',
        'default_value' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }
}

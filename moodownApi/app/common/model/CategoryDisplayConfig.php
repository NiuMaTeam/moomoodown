<?php

namespace app\common\model;

use support\Model;

/**
 * mo_category_display_configs
 *
 * @property int|null $id 配置ID
 * @property int|null $category_id 分类ID
 * @property int|null $list_template_id 列表页模板ID
 * @property int|null $detail_template_id 详情页模板ID
 * @property int|null $reader_template_id 阅读页模板ID
 * @property int|null $list_template_version_id 当前使用的列表模板版本
 * @property int|null $detail_template_version_id 当前使用的详情模板版本
 * @property int|null $reader_template_version_id 当前使用的阅读模板版本
 * @property string|null $load_mode 加载方式：pagination、infinite、load_more
 * @property int|null $page_size 每页数量
 * @property string|null $default_sort_field 默认排序字段
 * @property string|null $default_sort_direction 默认排序方向：asc、desc
 * @property array|null $list_config 列表页分类级配置
 * @property array|null $detail_config 详情页分类级配置
 * @property array|null $reader_config 阅读页分类级配置
 * @property int|null $inherit_global_list 是否继承全局列表配置：0否，1是
 * @property int|null $inherit_global_detail 是否继承全局详情配置：0否，1是
 * @property int|null $inherit_global_reader 是否继承全局阅读配置：0否，1是
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Category|null $category
 * @property-read \app\common\model\Template|null $detailTemplate
 * @property-read \app\common\model\TemplateVersion|null $detailTemplateVersion
 * @property-read \app\common\model\Template|null $listTemplate
 * @property-read \app\common\model\TemplateVersion|null $listTemplateVersion
 * @property-read \app\common\model\Template|null $readerTemplate
 * @property-read \app\common\model\TemplateVersion|null $readerTemplateVersion
 */
class CategoryDisplayConfig extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'category_display_configs';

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
        'list_config' => 'array',
        'detail_config' => 'array',
        'reader_config' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function detailTemplate()
    {
        return $this->belongsTo(Template::class, 'detail_template_id', 'id');
    }

    public function detailTemplateVersion()
    {
        return $this->belongsTo(TemplateVersion::class, 'detail_template_version_id', 'id');
    }

    public function listTemplate()
    {
        return $this->belongsTo(Template::class, 'list_template_id', 'id');
    }

    public function listTemplateVersion()
    {
        return $this->belongsTo(TemplateVersion::class, 'list_template_version_id', 'id');
    }

    public function readerTemplate()
    {
        return $this->belongsTo(Template::class, 'reader_template_id', 'id');
    }

    public function readerTemplateVersion()
    {
        return $this->belongsTo(TemplateVersion::class, 'reader_template_version_id', 'id');
    }
}

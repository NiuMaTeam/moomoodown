<?php

namespace app\common\model;

use support\Model;

/**
 * mo_home_sections
 *
 * @property int|null $id 首页板块ID
 * @property string|null $code 板块唯一代码
 * @property string|null $title 板块标题
 * @property string|null $subtitle 板块副标题
 * @property string|null $section_type 板块类型：categories、resources、ranking、banner、custom
 * @property string|null $data_source 数据来源：manual、latest、popular、sales、category
 * @property int|null $category_id 指定数据分类ID
 * @property int|null $item_limit 最多展示数量
 * @property string|null $more_link 查看更多跳转地址
 * @property array|null $config 布局、列数、颜色和响应式等板块配置
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Category|null $category
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSectionItem> $sectionHomeSectionItems
 */
class HomeSection extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'home_sections';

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
        'config' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function sectionHomeSectionItems()
    {
        return $this->hasMany(HomeSectionItem::class, 'section_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(HomeSectionItem::class, 'section_id', 'id');
    }
}

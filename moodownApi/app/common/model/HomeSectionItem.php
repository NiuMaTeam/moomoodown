<?php

namespace app\common\model;

use support\Model;

/**
 * mo_home_section_items
 *
 * @property int|null $id 板块内容ID
 * @property int|null $section_id 所属首页板块ID
 * @property string|null $item_type 内容类型：resource、article、category、banner、custom
 * @property int|null $resource_id 资源或文章ID
 * @property int|null $category_id 分类ID
 * @property int|null $banner_id Banner ID
 * @property string|null $title 自定义标题，为空使用关联内容标题
 * @property string|null $description 自定义描述
 * @property int|null $image_file_id 自定义图片文件ID
 * @property string|null $target_url 自定义跳转地址
 * @property array|null $extra_data 扩展数据
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\Banner|null $banner
 * @property-read \app\common\model\Category|null $category
 * @property-read \app\common\model\File|null $imageFile
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\HomeSection|null $section
 */
class HomeSectionItem extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'home_section_items';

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
        'extra_data' => 'array',
    ];

    public function banner()
    {
        return $this->belongsTo(Banner::class, 'banner_id', 'id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function imageFile()
    {
        return $this->belongsTo(File::class, 'image_file_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function section()
    {
        return $this->belongsTo(HomeSection::class, 'section_id', 'id');
    }
}

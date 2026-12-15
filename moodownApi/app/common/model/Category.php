<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_categories
 *
 * @property int|null $id 分类ID
 * @property int|null $parent_id 父分类ID，顶级分类为空
 * @property string|null $name 分类名称
 * @property string|null $slug 分类路由标识
 * @property string|null $description 分类说明
 * @property int|null $icon_file_id
 * @property int|null $cover_file_id
 * @property int|null $banner_file_id
 * @property string|null $theme_color 分类主题颜色
 * @property string|null $content_type 内容类型：marketplace、gallery、serial、article、forum
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $is_navigation 是否显示在导航：0否，1是
 * @property int|null $is_featured 是否推荐分类：0否，1是
 * @property int|null $sort 排序值
 * @property int|null $resource_count 资源数量缓存
 * @property string|null $seo_title SEO标题
 * @property string|null $seo_keywords SEO关键词
 * @property string|null $seo_description SEO描述
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $bannerFile
 * @property-read \app\common\model\File|null $coverFile
 * @property-read \app\common\model\File|null $iconFile
 * @property-read \app\common\model\Category|null $parent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Banner> $targetCategoryBanners
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Category> $children
 * @property-read \app\common\model\CategoryDisplayConfig|null $categoryDisplayConfig
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryFilterField> $categoryFilterFields
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSectionItem> $homeSectionItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSection> $homeSections
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\NavigationItem> $targetCategoryNavigationItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceCategory> $resourceCategories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $primaryCategoryResources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SearchLog> $searchLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $resources
 */
class Category extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'categories';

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

    public function bannerFile()
    {
        return $this->belongsTo(File::class, 'banner_file_id', 'id');
    }

    public function categoryDisplayConfig()
    {
        return $this->hasOne(CategoryDisplayConfig::class, 'category_id', 'id');
    }

    public function categoryFilterFields()
    {
        return $this->hasMany(CategoryFilterField::class, 'category_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id', 'id');
    }

    public function coverFile()
    {
        return $this->belongsTo(File::class, 'cover_file_id', 'id');
    }

    public function homeSectionItems()
    {
        return $this->hasMany(HomeSectionItem::class, 'category_id', 'id');
    }

    public function homeSections()
    {
        return $this->hasMany(HomeSection::class, 'category_id', 'id');
    }

    public function iconFile()
    {
        return $this->belongsTo(File::class, 'icon_file_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id', 'id');
    }

    public function primaryCategoryResources()
    {
        return $this->hasMany(Resource::class, 'primary_category_id', 'id');
    }

    public function resourceCategories()
    {
        return $this->hasMany(ResourceCategory::class, 'category_id', 'id');
    }

    public function resources()
    {
        return $this->belongsToMany(Resource::class, 'resource_categories', 'category_id', 'resource_id');
    }

    public function searchLogs()
    {
        return $this->hasMany(SearchLog::class, 'category_id', 'id');
    }

    public function targetCategoryBanners()
    {
        return $this->hasMany(Banner::class, 'target_category_id', 'id');
    }

    public function targetCategoryNavigationItems()
    {
        return $this->hasMany(NavigationItem::class, 'target_category_id', 'id');
    }
}

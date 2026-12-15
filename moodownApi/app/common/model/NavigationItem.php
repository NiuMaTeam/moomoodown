<?php

namespace app\common\model;

use support\Model;

/**
 * mo_navigation_items
 *
 * @property int|null $id 导航菜单ID
 * @property int|null $parent_id 父菜单ID，顶级菜单为空
 * @property string|null $location 菜单位置：header、footer、mobile、user_center
 * @property string|null $title 菜单名称
 * @property int|null $icon_file_id 自定义菜单图标文件ID
 * @property string|null $icon_name 组件图标名称，例如mdi-home-outline
 * @property string|null $target_type 跳转类型：home、resource、article、category、url、none
 * @property int|null $target_resource_id 目标资源或文章ID
 * @property int|null $target_category_id 目标分类ID
 * @property string|null $target_url 自定义URL或站内路径
 * @property string|null $open_target 打开方式：_self、_blank
 * @property string|null $permission 显示权限：空表示全部，guest、user、member、admin
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $iconFile
 * @property-read \app\common\model\NavigationItem|null $parent
 * @property-read \app\common\model\Category|null $targetCategory
 * @property-read \app\common\model\Resource|null $targetResource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\NavigationItem> $children
 */
class NavigationItem extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'navigation_items';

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

    public function children()
    {
        return $this->hasMany(NavigationItem::class, 'parent_id', 'id');
    }

    public function iconFile()
    {
        return $this->belongsTo(File::class, 'icon_file_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(NavigationItem::class, 'parent_id', 'id');
    }

    public function targetCategory()
    {
        return $this->belongsTo(Category::class, 'target_category_id', 'id');
    }

    public function targetResource()
    {
        return $this->belongsTo(Resource::class, 'target_resource_id', 'id');
    }
}

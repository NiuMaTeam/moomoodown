<?php

namespace app\common\model;

use support\Model;

/**
 * mo_banners
 *
 * @property int|null $id Banner ID
 * @property string|null $title Banner标题
 * @property string|null $subtitle Banner副标题
 * @property int|null $image_file_id PC端图片文件ID
 * @property int|null $mobile_image_file_id 移动端图片文件ID
 * @property string|null $position 展示位置：home、category、resource、user_center等
 * @property string|null $position_value 展示位置附加值，例如指定分类slug或页面标识
 * @property string|null $target_type 跳转类型：none、resource、article、category、external_url
 * @property int|null $target_resource_id 目标资源或文章ID，article也是资源
 * @property int|null $target_category_id 目标分类ID
 * @property string|null $target_url 外部URL或自定义站内路径
 * @property string|null $open_target 打开方式：_self、_blank
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $started_at 开始展示时间
 * @property string|null $ended_at 结束展示时间
 * @property int|null $created_by 创建管理员ID
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $createdBy
 * @property-read \app\common\model\File|null $imageFile
 * @property-read \app\common\model\File|null $mobileImageFile
 * @property-read \app\common\model\Category|null $targetCategory
 * @property-read \app\common\model\Resource|null $targetResource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSectionItem> $homeSectionItems
 */
class Banner extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'banners';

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
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(AdminUser::class, 'created_by', 'id');
    }

    public function homeSectionItems()
    {
        return $this->hasMany(HomeSectionItem::class, 'banner_id', 'id');
    }

    public function imageFile()
    {
        return $this->belongsTo(File::class, 'image_file_id', 'id');
    }

    public function mobileImageFile()
    {
        return $this->belongsTo(File::class, 'mobile_image_file_id', 'id');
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

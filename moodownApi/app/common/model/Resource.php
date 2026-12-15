<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_resources
 *
 * @property int|null $id 资源ID
 * @property string|null $resource_no 资源编号
 * @property int|null $user_id 统一发布用户ID
 * @property int|null $admin_id 历史后台管理员ID，仅用于兼容审计
 * @property int|null $primary_category_id 主分类ID
 * @property string|null $content_type 内容类型：marketplace、gallery、serial、article、forum
 * @property string|null $title 资源标题
 * @property string|null $subtitle 资源副标题
 * @property string|null $slug 资源路由标识
 * @property string|null $summary 资源摘要
 * @property int|null $cover_file_id
 * @property int|null $banner_file_id
 * @property string|null $author_name 原作者或资源作者
 * @property string|null $version_name 当前版本名称
 * @property string|null $language 资源语言
 * @property string|null $platform 运行平台
 * @property string|null $runtime_environment 运行环境
 * @property int|null $file_size 资源文件总大小，单位字节
 * @property string|null $access_type 访问类型：free、paid、member、password
 * @property float|null $price 普通购买价格
 * @property int|null $points_price 积分兑换价格
 * @property int|null $allow_comment 是否允许评论：0否，1是
 * @property int|null $allow_download 是否允许下载：0否，1是
 * @property int|null $allow_preview 是否允许预览：0否，1是
 * @property int|null $is_featured 是否推荐：0否，1是
 * @property int|null $is_top 是否置顶：0否，1是
 * @property int|null $is_original 是否原创：0否，1是
 * @property int|null $status 状态：0草稿，1待审核，2已发布，3已拒绝，4已下架
 * @property string|null $reject_reason 审核拒绝原因
 * @property int|null $sort 排序值
 * @property string|null $published_at 发布时间
 * @property string|null $last_updated_at 内容最后更新时间
 * @property string|null $seo_title SEO标题
 * @property string|null $seo_keywords SEO关键词
 * @property string|null $seo_description SEO描述
 * @property array|null $extra_data 不同资源类型的扩展字段
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\AdminUser|null $admin
 * @property-read \app\common\model\File|null $bannerFile
 * @property-read \app\common\model\File|null $coverFile
 * @property-read \app\common\model\Category|null $primaryCategory
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Banner> $targetResourceBanners
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $comments
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSectionItem> $homeSectionItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\NavigationItem> $targetResourceNavigationItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\OrderItem> $orderItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceAuditLog> $resourceAuditLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceCategory> $resourceCategories
 * @property-read \app\common\model\ResourceContent|null $resourceContent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLink> $resourceDownloadLinks
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLog> $resourceDownloadLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFavorite> $resourceFavorites
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileDirectory> $resourceFileDirectories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileRelation> $resourceFileRelations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceImage> $resourceImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceLike> $resourceLikes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceMembershipRule> $resourceMembershipRules
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceRating> $resourceRatings
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceShare> $resourceShares
 * @property-read \app\common\model\ResourceStatistic|null $resourceStatistic
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceTag> $resourceTags
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceVersion> $resourceVersions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceView> $resourceViews
 * @property-read \app\common\model\Serial|null $serial
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserResourceEntitlement> $userResourceEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Tag> $tags
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Category> $categories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $likedUsers
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $favoritedUsers
 */
class Resource extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resources';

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
        'price' => 'decimal:2',
        'published_at' => 'datetime',
        'last_updated_at' => 'datetime',
        'extra_data' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }

    public function bannerFile()
    {
        return $this->belongsTo(File::class, 'banner_file_id', 'id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'resource_categories', 'resource_id', 'category_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'resource_id', 'id');
    }

    public function coverFile()
    {
        return $this->belongsTo(File::class, 'cover_file_id', 'id');
    }

    public function favoritedUsers()
    {
        return $this->belongsToMany(User::class, 'resource_favorites', 'resource_id', 'user_id');
    }

    public function homeSectionItems()
    {
        return $this->hasMany(HomeSectionItem::class, 'resource_id', 'id');
    }

    public function likedUsers()
    {
        return $this->belongsToMany(User::class, 'resource_likes', 'resource_id', 'user_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'resource_id', 'id');
    }

    public function primaryCategory()
    {
        return $this->belongsTo(Category::class, 'primary_category_id', 'id');
    }

    public function resourceAuditLogs()
    {
        return $this->hasMany(ResourceAuditLog::class, 'resource_id', 'id');
    }

    public function resourceCategories()
    {
        return $this->hasMany(ResourceCategory::class, 'resource_id', 'id');
    }

    public function resourceContent()
    {
        return $this->hasOne(ResourceContent::class, 'resource_id', 'id');
    }

    public function resourceDownloadLinks()
    {
        return $this->hasMany(ResourceDownloadLink::class, 'resource_id', 'id');
    }

    public function resourceDownloadLogs()
    {
        return $this->hasMany(ResourceDownloadLog::class, 'resource_id', 'id');
    }

    public function resourceFavorites()
    {
        return $this->hasMany(ResourceFavorite::class, 'resource_id', 'id');
    }

    public function resourceFileDirectories()
    {
        return $this->hasMany(ResourceFileDirectory::class, 'resource_id', 'id');
    }

    public function resourceFileRelations()
    {
        return $this->hasMany(ResourceFileRelation::class, 'resource_id', 'id');
    }

    public function resourceImages()
    {
        return $this->hasMany(ResourceImage::class, 'resource_id', 'id');
    }

    public function resourceLikes()
    {
        return $this->hasMany(ResourceLike::class, 'resource_id', 'id');
    }

    public function resourceMembershipRules()
    {
        return $this->hasMany(ResourceMembershipRule::class, 'resource_id', 'id');
    }

    public function resourceRatings()
    {
        return $this->hasMany(ResourceRating::class, 'resource_id', 'id');
    }

    public function resourceShares()
    {
        return $this->hasMany(ResourceShare::class, 'resource_id', 'id');
    }

    public function resourceStatistic()
    {
        return $this->hasOne(ResourceStatistic::class, 'resource_id', 'id');
    }

    public function resourceTags()
    {
        return $this->hasMany(ResourceTag::class, 'resource_id', 'id');
    }

    public function resourceVersions()
    {
        return $this->hasMany(ResourceVersion::class, 'resource_id', 'id');
    }

    public function resourceViews()
    {
        return $this->hasMany(ResourceView::class, 'resource_id', 'id');
    }

    public function serial()
    {
        return $this->hasOne(Serial::class, 'resource_id', 'id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'resource_tags', 'resource_id', 'tag_id');
    }

    public function targetResourceBanners()
    {
        return $this->hasMany(Banner::class, 'target_resource_id', 'id');
    }

    public function targetResourceNavigationItems()
    {
        return $this->hasMany(NavigationItem::class, 'target_resource_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function userResourceEntitlements()
    {
        return $this->hasMany(UserResourceEntitlement::class, 'resource_id', 'id');
    }
}

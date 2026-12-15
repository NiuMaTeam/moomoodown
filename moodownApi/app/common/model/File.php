<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_files
 *
 * @property int|null $id 文件ID
 * @property string|null $file_no 文件唯一编号
 * @property int|null $user_id 上传用户ID
 * @property int|null $admin_id 上传管理员ID
 * @property string|null $disk 存储驱动：local、qiniu、oss、cos、s3
 * @property string|null $file_type 文件类型：image、archive、document、video、audio、other
 * @property string|null $original_name 用户上传时的原始文件名
 * @property string|null $file_name 存储后的文件名
 * @property string|null $extension 文件扩展名
 * @property string|null $mime_type MIME类型
 * @property string|null $path 存储相对路径或对象存储Key
 * @property string|null $url 文件访问地址缓存，可由disk和path动态生成
 * @property int|null $file_size 文件大小，单位字节
 * @property string|null $file_hash 文件哈希
 * @property string|null $hash_type 哈希算法
 * @property int|null $width 图片或视频宽度
 * @property int|null $height 图片或视频高度
 * @property int|null $duration 音视频时长，单位秒
 * @property string|null $visibility 访问权限：public、private
 * @property int|null $status 状态：0处理中，1正常，2失效，3隔离
 * @property int|null $reference_count 文件引用次数缓存
 * @property array|null $metadata 文件扩展信息
 * @property string|null $created_at 上传时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\AdminUser|null $admin
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\AdminUser> $avatarFileAdminUsers
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Banner> $imageFileBanners
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Banner> $mobileImageFileBanners
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Category> $bannerFileCategories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Category> $coverFileCategories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Category> $iconFileCategories
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\HomeSectionItem> $imageFileHomeSectionItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\MembershipLevel> $iconFileMembershipLevels
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\NavigationItem> $iconFileNavigationItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Notice> $imageFileNotices
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\OrderItem> $itemCoverFileOrderItems
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFileRelation> $resourceFileRelations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceImage> $resourceImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceImage> $thumbnailFileResourceImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $bannerFileResources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $coverFileResources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialChapterImage> $serialChapterImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialChapter> $coverFileSerialChapters
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialEpisodeVideo> $serialEpisodeVideos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialEpisodeVideo> $posterFileSerialEpisodeVideos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialEpisodeVideo> $subtitleFileSerialEpisodeVideos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialVolume> $coverFileSerialVolumes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Tag> $iconFileTags
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Template> $previewFileTemplates
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserAuthAccount> $providerAvatarFileUserAuthAccounts
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserLevel> $iconFileUserLevels
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $avatarFileUsers
 */
class File extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'files';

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
        'metadata' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class, 'admin_id', 'id');
    }

    public function avatarFileAdminUsers()
    {
        return $this->hasMany(AdminUser::class, 'avatar_file_id', 'id');
    }

    public function avatarFileUsers()
    {
        return $this->hasMany(User::class, 'avatar_file_id', 'id');
    }

    public function bannerFileCategories()
    {
        return $this->hasMany(Category::class, 'banner_file_id', 'id');
    }

    public function bannerFileResources()
    {
        return $this->hasMany(Resource::class, 'banner_file_id', 'id');
    }

    public function coverFileCategories()
    {
        return $this->hasMany(Category::class, 'cover_file_id', 'id');
    }

    public function coverFileResources()
    {
        return $this->hasMany(Resource::class, 'cover_file_id', 'id');
    }

    public function coverFileSerialChapters()
    {
        return $this->hasMany(SerialChapter::class, 'cover_file_id', 'id');
    }

    public function coverFileSerialVolumes()
    {
        return $this->hasMany(SerialVolume::class, 'cover_file_id', 'id');
    }

    public function iconFileCategories()
    {
        return $this->hasMany(Category::class, 'icon_file_id', 'id');
    }

    public function iconFileMembershipLevels()
    {
        return $this->hasMany(MembershipLevel::class, 'icon_file_id', 'id');
    }

    public function iconFileNavigationItems()
    {
        return $this->hasMany(NavigationItem::class, 'icon_file_id', 'id');
    }

    public function iconFileTags()
    {
        return $this->hasMany(Tag::class, 'icon_file_id', 'id');
    }

    public function iconFileUserLevels()
    {
        return $this->hasMany(UserLevel::class, 'icon_file_id', 'id');
    }

    public function imageFileBanners()
    {
        return $this->hasMany(Banner::class, 'image_file_id', 'id');
    }

    public function imageFileHomeSectionItems()
    {
        return $this->hasMany(HomeSectionItem::class, 'image_file_id', 'id');
    }

    public function imageFileNotices()
    {
        return $this->hasMany(Notice::class, 'image_file_id', 'id');
    }

    public function itemCoverFileOrderItems()
    {
        return $this->hasMany(OrderItem::class, 'item_cover_file_id', 'id');
    }

    public function mobileImageFileBanners()
    {
        return $this->hasMany(Banner::class, 'mobile_image_file_id', 'id');
    }

    public function posterFileSerialEpisodeVideos()
    {
        return $this->hasMany(SerialEpisodeVideo::class, 'poster_file_id', 'id');
    }

    public function previewFileTemplates()
    {
        return $this->hasMany(Template::class, 'preview_file_id', 'id');
    }

    public function providerAvatarFileUserAuthAccounts()
    {
        return $this->hasMany(UserAuthAccount::class, 'provider_avatar_file_id', 'id');
    }

    public function resourceFileRelations()
    {
        return $this->hasMany(ResourceFileRelation::class, 'file_id', 'id');
    }

    public function resourceImages()
    {
        return $this->hasMany(ResourceImage::class, 'file_id', 'id');
    }

    public function serialChapterImages()
    {
        return $this->hasMany(SerialChapterImage::class, 'file_id', 'id');
    }

    public function serialEpisodeVideos()
    {
        return $this->hasMany(SerialEpisodeVideo::class, 'file_id', 'id');
    }

    public function subtitleFileSerialEpisodeVideos()
    {
        return $this->hasMany(SerialEpisodeVideo::class, 'subtitle_file_id', 'id');
    }

    public function thumbnailFileResourceImages()
    {
        return $this->hasMany(ResourceImage::class, 'thumbnail_file_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_serial_chapters
 *
 * @property int|null $id 章节ID
 * @property int|null $serial_id 连载作品ID
 * @property int|null $volume_id 所属分卷ID
 * @property float|null $chapter_no 章节编号
 * @property string|null $title 章节标题
 * @property string|null $subtitle 章节副标题
 * @property string|null $summary 章节简介
 * @property int|null $cover_file_id 章节封面或剧集缩略图
 * @property string|null $access_type 访问类型：free、paid、member
 * @property float|null $price 章节购买价格
 * @property int|null $points_price 章节积分价格
 * @property int|null $preview_percentage 免费预览比例，0到100
 * @property int|null $word_count 小说字数
 * @property int|null $image_count 漫画图片数量
 * @property int|null $duration 动漫时长，单位秒
 * @property int|null $view_count 浏览或播放次数
 * @property int|null $purchase_count 购买次数
 * @property int|null $status 状态：0草稿，1待审核，2已发布，3已下架
 * @property int|null $is_preview 是否试看章节：0否，1是
 * @property int|null $sort 排序值
 * @property string|null $published_at 发布时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $coverFile
 * @property-read \app\common\model\Serial|null $serial
 * @property-read \app\common\model\SerialVolume|null $volume
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $chapterComments
 * @property-read \app\common\model\SerialChapterContent|null $chapterSerialChapterContent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialChapterImage> $chapterSerialChapterImages
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialEpisodeVideo> $chapterSerialEpisodeVideos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Serial> $latestChapterSerials
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserChapterEntitlement> $chapterUserChapterEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingHistory> $chapterUserReadingHistory
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingProgress> $chapterUserReadingProgress
 */
class SerialChapter extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serial_chapters';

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
        'chapter_no' => 'decimal:2',
        'price' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    public function chapterComments()
    {
        return $this->hasMany(Comment::class, 'chapter_id', 'id');
    }

    public function chapterSerialChapterContent()
    {
        return $this->hasOne(SerialChapterContent::class, 'chapter_id', 'id');
    }

    public function chapterSerialChapterImages()
    {
        return $this->hasMany(SerialChapterImage::class, 'chapter_id', 'id');
    }

    public function chapterSerialEpisodeVideos()
    {
        return $this->hasMany(SerialEpisodeVideo::class, 'chapter_id', 'id');
    }

    public function chapterUserChapterEntitlements()
    {
        return $this->hasMany(UserChapterEntitlement::class, 'chapter_id', 'id');
    }

    public function chapterUserReadingHistory()
    {
        return $this->hasMany(UserReadingHistory::class, 'chapter_id', 'id');
    }

    public function chapterUserReadingProgress()
    {
        return $this->hasMany(UserReadingProgress::class, 'chapter_id', 'id');
    }

    public function coverFile()
    {
        return $this->belongsTo(File::class, 'cover_file_id', 'id');
    }

    public function latestChapterSerials()
    {
        return $this->hasMany(Serial::class, 'latest_chapter_id', 'id');
    }

    public function serial()
    {
        return $this->belongsTo(Serial::class, 'serial_id', 'id');
    }

    public function volume()
    {
        return $this->belongsTo(SerialVolume::class, 'volume_id', 'id');
    }
}

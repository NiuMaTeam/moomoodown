<?php

namespace app\common\model;

use support\Model;

/**
 * mo_serials
 *
 * @property int|null $id 连载作品ID
 * @property int|null $resource_id 对应资源ID
 * @property string|null $serial_type 作品类型：novel、comic、anime
 * @property string|null $author 作者
 * @property string|null $artist 画师
 * @property string|null $director 导演
 * @property string|null $studio 制作公司
 * @property string|null $region 地区
 * @property string|null $language 语言
 * @property string|null $age_rating 年龄分级
 * @property string|null $serial_status 连载状态：ongoing、completed、paused
 * @property int|null $release_year 发行年份
 * @property int|null $total_volumes 总卷数缓存
 * @property int|null $total_chapters 总章节数缓存
 * @property int|null $latest_chapter_id 最新章节ID缓存
 * @property string|null $latest_chapter_title 最新章节标题缓存
 * @property string|null $latest_updated_at 最后章节更新时间
 * @property array|null $metadata 作品扩展信息
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\SerialChapter|null $latestChapter
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialChapter> $serialChapters
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialVolume> $serialVolumes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingHistory> $userReadingHistory
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingProgress> $userReadingProgress
 */
class Serial extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serials';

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
        'latest_updated_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function latestChapter()
    {
        return $this->belongsTo(SerialChapter::class, 'latest_chapter_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function serialChapters()
    {
        return $this->hasMany(SerialChapter::class, 'serial_id', 'id');
    }

    public function serialVolumes()
    {
        return $this->hasMany(SerialVolume::class, 'serial_id', 'id');
    }

    public function userReadingHistory()
    {
        return $this->hasMany(UserReadingHistory::class, 'serial_id', 'id');
    }

    public function userReadingProgress()
    {
        return $this->hasMany(UserReadingProgress::class, 'serial_id', 'id');
    }
}

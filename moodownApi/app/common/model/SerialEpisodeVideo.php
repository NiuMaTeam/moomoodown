<?php

namespace app\common\model;

use support\Model;

/**
 * mo_serial_episode_videos
 *
 * @property int|null $id 视频源ID
 * @property int|null $chapter_id 对应剧集章节ID
 * @property string|null $source_type 视频源类型：file、hls、dash、external
 * @property string|null $quality 清晰度：original、1080p、720p、480p
 * @property int|null $file_id 上传的视频文件ID
 * @property string|null $source_url HLS、DASH或第三方视频地址
 * @property int|null $poster_file_id 视频封面文件ID
 * @property int|null $subtitle_file_id 字幕文件ID
 * @property int|null $duration 视频时长，单位秒
 * @property int|null $is_default 是否默认播放源
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property array|null $metadata 视频编码、分辨率等信息
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\File|null $file
 * @property-read \app\common\model\File|null $posterFile
 * @property-read \app\common\model\File|null $subtitleFile
 */
class SerialEpisodeVideo extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serial_episode_videos';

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

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }

    public function posterFile()
    {
        return $this->belongsTo(File::class, 'poster_file_id', 'id');
    }

    public function subtitleFile()
    {
        return $this->belongsTo(File::class, 'subtitle_file_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_reading_progress
 *
 * @property int|null $id 阅读进度ID
 * @property int|null $user_id 用户ID
 * @property int|null $serial_id 连载作品ID
 * @property int|null $chapter_id 当前章节ID
 * @property string|null $progress_type 进度类型：position、percentage、time
 * @property int|null $progress_value 文字位置、图片页码或视频秒数
 * @property float|null $progress_percentage 阅读或观看百分比
 * @property int|null $is_completed 当前章节是否完成：0否，1是
 * @property string|null $last_read_at 最后阅读时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\Serial|null $serial
 * @property-read \app\common\model\User|null $user
 */
class UserReadingProgress extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_reading_progress';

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
        'progress_percentage' => 'decimal:2',
        'last_read_at' => 'datetime',
    ];

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }

    public function serial()
    {
        return $this->belongsTo(Serial::class, 'serial_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

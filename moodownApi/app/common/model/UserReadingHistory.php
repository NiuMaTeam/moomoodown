<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_reading_history
 *
 * @property int|null $id 阅读历史ID
 * @property int|null $user_id 用户ID
 * @property int|null $serial_id 连载作品ID
 * @property int|null $chapter_id 章节ID
 * @property int|null $progress_value 离开章节时的阅读位置或播放秒数
 * @property float|null $progress_percentage 阅读或观看百分比
 * @property int|null $duration_seconds 本次停留时长，单位秒
 * @property string|null $device_type 设备类型：desktop、mobile、tablet
 * @property string|null $ip_address 访问IP
 * @property string|null $created_at 访问时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\Serial|null $serial
 * @property-read \app\common\model\User|null $user
 */
class UserReadingHistory extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_reading_history';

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
        'progress_percentage' => 'decimal:2',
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

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_serial_volumes
 *
 * @property int|null $id 分卷ID
 * @property int|null $serial_id 连载作品ID
 * @property int|null $volume_no 卷号或季度号
 * @property string|null $title 分卷标题
 * @property string|null $description 分卷介绍
 * @property int|null $cover_file_id 分卷封面文件ID
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $published_at 发布时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $coverFile
 * @property-read \app\common\model\Serial|null $serial
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SerialChapter> $volumeSerialChapters
 */
class SerialVolume extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serial_volumes';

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
        'published_at' => 'datetime',
    ];

    public function coverFile()
    {
        return $this->belongsTo(File::class, 'cover_file_id', 'id');
    }

    public function serial()
    {
        return $this->belongsTo(Serial::class, 'serial_id', 'id');
    }

    public function volumeSerialChapters()
    {
        return $this->hasMany(SerialChapter::class, 'volume_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_jobs
 *
 * @property int|null $id 任务ID
 * @property string|null $queue 队列名称
 * @property string|null $job_type 任务类型：novel_split、archive_parse、email_send、image_process等
 * @property string|null $payload 任务参数JSON
 * @property int|null $status 状态：0等待，1执行中，2成功，3失败，4取消
 * @property int|null $attempts 已尝试次数
 * @property int|null $max_attempts 最大尝试次数
 * @property int|null $progress 任务进度百分比，0到100
 * @property string|null $available_at 允许开始执行时间
 * @property string|null $reserved_at 任务被消费者领取时间
 * @property string|null $started_at 任务实际开始时间
 * @property string|null $completed_at 任务完成时间
 * @property string|null $created_at 任务创建时间
 * @property string|null $updated_at 更新时间
 */
class Job extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jobs';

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
        'available_at' => 'datetime',
        'reserved_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}

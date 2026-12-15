<?php

namespace app\common\model;

use support\Model;

/**
 * mo_failed_jobs
 *
 * @property int|null $id 失败任务ID
 * @property int|null $job_id 原任务ID
 * @property string|null $queue 队列名称
 * @property string|null $job_type 任务类型
 * @property string|null $payload 任务参数JSON
 * @property string|null $exception 异常堆栈信息
 * @property int|null $attempts 失败前尝试次数
 * @property string|null $failed_at 最终失败时间
 * @property string|null $retried_at 重新投递时间
 * @property string|null $resolved_at 问题解决时间
 */
class FailedJob extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'failed_jobs';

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
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'failed_at' => 'datetime',
        'retried_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];
}

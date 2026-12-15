<?php

namespace app\common\model;

use support\Model;

/**
 * mo_job_logs
 *
 * @property int|null $id 任务日志ID
 * @property int|null $job_id 任务ID
 * @property string|null $job_type 任务类型
 * @property int|null $status 执行状态：1开始，2成功，3失败，4重试
 * @property string|null $message 执行说明或错误摘要
 * @property int|null $progress 记录时任务进度百分比
 * @property int|null $duration_ms 任务执行耗时，单位毫秒
 * @property string|null $created_at 日志时间
 */
class JobLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'job_logs';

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
}

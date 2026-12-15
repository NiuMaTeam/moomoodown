<?php

namespace app\common\model;

use support\Model;

/**
 * mo_reports
 *
 * @property int|null $id
 * @property int|null $user_id 举报用户ID
 * @property string|null $target_type resource、comment、user
 * @property int|null $target_id 被举报对象ID
 * @property string|null $reason_type 举报原因类型
 * @property string|null $reason
 * @property array|null $evidence_file_ids 证据文件ID数组
 * @property int|null $status 0待处理，1处理中，2已处理，3已驳回
 * @property int|null $processed_by
 * @property string|null $processed_result
 * @property string|null $processed_at
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read \app\common\model\AdminUser|null $processedBy
 * @property-read \app\common\model\User|null $user
 */
class Report extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reports';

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
        'evidence_file_ids' => 'array',
        'processed_at' => 'datetime',
    ];

    public function processedBy()
    {
        return $this->belongsTo(AdminUser::class, 'processed_by', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

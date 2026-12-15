<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_feedback
 *
 * @property int|null $id 反馈ID
 * @property string|null $feedback_no 反馈编号
 * @property int|null $user_id 反馈用户ID，游客反馈时为空
 * @property string|null $type 反馈类型：feedback、bug、complaint、suggestion
 * @property string|null $title 反馈标题
 * @property string|null $content 反馈内容
 * @property string|null $contact 联系方式
 * @property array|null $file_ids 反馈附件文件ID数组
 * @property int|null $status 状态：0待处理，1处理中，2已完成，3已关闭
 * @property int|null $processed_by 处理管理员ID
 * @property string|null $reply_content 管理员回复内容
 * @property string|null $processed_at 处理完成时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $processedBy
 * @property-read \app\common\model\User|null $user
 */
class UserFeedback extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_feedback';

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
        'file_ids' => 'array',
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

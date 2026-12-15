<?php

namespace app\common\model;

use support\Model;

/**
 * mo_email_send_logs
 *
 * @property int|null $id 邮件日志ID
 * @property int|null $user_id 关联用户ID
 * @property string|null $email 收件邮箱
 * @property string|null $mail_type 邮件类型：verification、register、reset_password、notice等
 * @property string|null $subject 邮件标题
 * @property string|null $content_summary 邮件内容摘要，不保存敏感验证码明文
 * @property int|null $status 状态：0待发送，1发送成功，2发送失败
 * @property string|null $provider_message_id 邮件服务商返回的消息ID
 * @property string|null $failure_reason 发送失败原因
 * @property int|null $attempt_count 发送尝试次数
 * @property string|null $sent_at 发送成功时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\User|null $user
 */
class EmailSendLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_send_logs';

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
        'sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

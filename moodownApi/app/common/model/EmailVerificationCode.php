<?php

namespace app\common\model;

use support\Model;

/**
 * mo_email_verification_codes
 *
 * @property int|null $id 记录ID
 * @property int|null $user_id 用户ID，注册前可为空
 * @property string|null $email 接收验证码的邮箱
 * @property string|null $purpose 用途：register、login、reset_password、bind_email、change_email
 * @property string|null $code_hash 验证码哈希，不保存明文验证码
 * @property int|null $status 状态：0未使用，1已使用，2已失效
 * @property int|null $attempt_count 验证失败次数
 * @property int|null $max_attempts 最大验证次数
 * @property string|null $request_ip 请求IP
 * @property string|null $expires_at 过期时间
 * @property string|null $used_at 使用时间
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\User|null $user
 */
class EmailVerificationCode extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_verification_codes';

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
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

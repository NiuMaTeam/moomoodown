<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_notifications
 *
 * @property int|null $id 通知ID
 * @property int|null $user_id 接收通知的用户ID
 * @property string|null $type 通知类型：system、order、resource、comment、follow、wallet
 * @property string|null $title 通知标题
 * @property string|null $content 通知内容
 * @property string|null $link 通知跳转地址
 * @property string|null $sender_type 发送者类型：system、admin、user
 * @property int|null $sender_id 发送者ID，根据sender_type确定来源
 * @property int|null $is_read 是否已读：0未读，1已读
 * @property string|null $read_at 阅读时间
 * @property array|null $data 通知扩展数据
 * @property string|null $created_at 创建时间
 * @property string|null $deleted_at 用户删除时间
 * @property-read \app\common\model\User|null $user
 */
class Notification extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notifications';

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
        'read_at' => 'datetime',
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

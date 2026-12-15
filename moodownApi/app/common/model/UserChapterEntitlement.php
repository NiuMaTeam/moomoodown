<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_chapter_entitlements
 *
 * @property int|null $id 章节授权ID
 * @property int|null $user_id 用户ID
 * @property int|null $chapter_id 章节ID
 * @property int|null $order_id 来源订单ID
 * @property int|null $order_item_id 来源订单明细ID
 * @property string|null $source_type 授权来源：purchase、membership、points、gift、admin
 * @property int|null $status 状态：0未生效，1有效，2已过期，3已撤销，4已退款
 * @property string|null $started_at 授权开始时间
 * @property string|null $expires_at 授权到期时间，永久为空
 * @property string|null $revoked_at 撤销时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\Order|null $order
 * @property-read \app\common\model\OrderItem|null $orderItem
 * @property-read \app\common\model\User|null $user
 */
class UserChapterEntitlement extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_chapter_entitlements';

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
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

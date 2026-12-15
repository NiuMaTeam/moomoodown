<?php

namespace app\common\model;

use support\Model;

/**
 * mo_order_items
 *
 * @property int|null $id 订单明细ID
 * @property int|null $order_id 订单ID
 * @property string|null $item_type 商品类型：resource、chapter、collection
 * @property int|null $resource_id 资源ID
 * @property int|null $resource_version_id 购买时的资源版本ID
 * @property int|null $target_id 扩展目标ID，例如章节ID或合集ID
 * @property string|null $item_title 商品标题快照
 * @property int|null $item_cover_file_id 商品封面文件ID快照
 * @property string|null $version_name 资源版本名称快照
 * @property float|null $unit_price 商品单价
 * @property int|null $quantity 购买数量
 * @property float|null $original_amount 明细原始金额
 * @property float|null $discount_amount 明细优惠金额
 * @property float|null $pay_amount 明细实付金额
 * @property float|null $refunded_amount 明细退款金额
 * @property int|null $access_duration_days 授权有效天数，0表示永久
 * @property array|null $item_snapshot 购买时完整商品快照
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $itemCoverFile
 * @property-read \app\common\model\Order|null $order
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\ResourceVersion|null $resourceVersion
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\RefundRecord> $refundRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserChapterEntitlement> $userChapterEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserResourceEntitlement> $userResourceEntitlements
 */
class OrderItem extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_items';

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
        'unit_price' => 'decimal:2',
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'item_snapshot' => 'array',
    ];

    public function itemCoverFile()
    {
        return $this->belongsTo(File::class, 'item_cover_file_id', 'id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function refundRecords()
    {
        return $this->hasMany(RefundRecord::class, 'order_item_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function resourceVersion()
    {
        return $this->belongsTo(ResourceVersion::class, 'resource_version_id', 'id');
    }

    public function userChapterEntitlements()
    {
        return $this->hasMany(UserChapterEntitlement::class, 'order_item_id', 'id');
    }

    public function userResourceEntitlements()
    {
        return $this->hasMany(UserResourceEntitlement::class, 'order_item_id', 'id');
    }
}

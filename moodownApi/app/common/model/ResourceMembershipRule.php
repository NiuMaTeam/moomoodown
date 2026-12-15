<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_membership_rules
 *
 * @property int|null $id 规则ID
 * @property int|null $resource_id 资源ID
 * @property int|null $membership_level_id 会员等级ID
 * @property string|null $access_type 权限类型：normal、discount、fixed_price、free、deny
 * @property float|null $discount_rate 资源单独折扣百分比，例如80表示8折；为空使用会员等级全局折扣
 * @property float|null $fixed_price 会员固定购买价格，仅fixed_price时使用
 * @property int|null $can_view 是否允许查看：0否，1是
 * @property int|null $can_preview 是否允许预览：0否，1是
 * @property int|null $can_download 是否允许下载：0否，1是
 * @property int|null $download_limit 该资源会员下载次数限制，0表示不限制
 * @property string|null $valid_from 规则生效时间
 * @property string|null $valid_until 规则结束时间
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $priority 规则优先级
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\MembershipLevel|null $membershipLevel
 * @property-read \app\common\model\Resource|null $resource
 */
class ResourceMembershipRule extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_membership_rules';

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
        'discount_rate' => 'decimal:2',
        'fixed_price' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
    ];

    public function membershipLevel()
    {
        return $this->belongsTo(MembershipLevel::class, 'membership_level_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }
}

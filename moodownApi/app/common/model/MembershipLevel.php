<?php

namespace app\common\model;

use support\Model;

/**
 * mo_membership_levels
 *
 * @property int|null $id 会员等级ID
 * @property string|null $code 会员代码：member、vip、svip
 * @property string|null $name 会员名称
 * @property int|null $icon_file_id
 * @property string|null $color 会员主题颜色
 * @property float|null $price 销售价格
 * @property float|null $original_price 原价
 * @property int|null $duration_days 有效天数，0表示永久
 * @property float|null $discount_rate 资源购买折扣百分比
 * @property int|null $daily_points 每日签到额外积分
 * @property int|null $daily_download_limit 每日下载次数，0不限制
 * @property array|null $benefits 会员权益配置
 * @property string|null $description 会员介绍
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\File|null $iconFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\MembershipOrder> $membershipOrders
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceMembershipRule> $resourceMembershipRules
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserMembership> $userMemberships
 */
class MembershipLevel extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'membership_levels';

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
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'benefits' => 'array',
    ];

    public function iconFile()
    {
        return $this->belongsTo(File::class, 'icon_file_id', 'id');
    }

    public function membershipOrders()
    {
        return $this->hasMany(MembershipOrder::class, 'membership_level_id', 'id');
    }

    public function resourceMembershipRules()
    {
        return $this->hasMany(ResourceMembershipRule::class, 'membership_level_id', 'id');
    }

    public function userMemberships()
    {
        return $this->hasMany(UserMembership::class, 'membership_level_id', 'id');
    }
}

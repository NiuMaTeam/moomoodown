<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_statistics
 *
 * @property int|null $id 统计ID
 * @property int|null $resource_id 资源ID
 * @property int|null $view_count 浏览次数
 * @property int|null $unique_view_count 独立访客数
 * @property int|null $download_count 下载次数
 * @property int|null $purchase_count 购买次数
 * @property int|null $like_count 点赞数
 * @property int|null $favorite_count 收藏数
 * @property int|null $comment_count 评论数
 * @property int|null $share_count 分享次数
 * @property int|null $rating_count 评分人数
 * @property int|null $rating_total 评分总分
 * @property float|null $rating_average 平均评分
 * @property float|null $revenue_amount 累计销售金额
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Resource|null $resource
 */
class ResourceStatistic extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_statistics';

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
        'rating_average' => 'decimal:2',
        'revenue_amount' => 'decimal:2',
    ];

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }
}

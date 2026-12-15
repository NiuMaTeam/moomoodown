<?php

namespace app\common\model;

use support\Model;

/**
 * mo_search_hotwords
 *
 * @property int|null $id 热词ID
 * @property string|null $keyword 搜索关键词
 * @property int|null $search_count 累计搜索次数
 * @property int|null $is_recommended 是否后台推荐：0否，1是
 * @property string|null $target_url 点击热词后的自定义地址
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 */
class SearchHotword extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'search_hotwords';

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
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_search_logs
 *
 * @property int|null $id 搜索记录ID
 * @property int|null $user_id 搜索用户ID，游客为空
 * @property string|null $keyword 搜索关键词
 * @property int|null $category_id 搜索时指定分类ID
 * @property int|null $result_count 搜索结果数量
 * @property string|null $ip_address 搜索IP
 * @property string|null $user_agent 浏览器User-Agent
 * @property string|null $created_at 搜索时间
 * @property-read \app\common\model\Category|null $category
 * @property-read \app\common\model\User|null $user
 */
class SearchLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'search_logs';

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

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

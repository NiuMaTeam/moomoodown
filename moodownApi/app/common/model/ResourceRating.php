<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_ratings
 *
 * @property int|null $id
 * @property int|null $user_id
 * @property int|null $resource_id
 * @property int|null $score 评分1至5
 * @property string|null $content 评分说明
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\User|null $user
 */
class ResourceRating extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_ratings';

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

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

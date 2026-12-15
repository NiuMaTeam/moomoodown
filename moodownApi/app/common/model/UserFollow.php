<?php

namespace app\common\model;

use support\Model;

/**
 * mo_user_follows
 *
 * @property int|null $id
 * @property int|null $follower_id 关注者
 * @property int|null $following_id 被关注者
 * @property string|null $created_at
 * @property-read \app\common\model\User|null $follower
 * @property-read \app\common\model\User|null $following
 */
class UserFollow extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_follows';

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

    public function follower()
    {
        return $this->belongsTo(User::class, 'follower_id', 'id');
    }

    public function following()
    {
        return $this->belongsTo(User::class, 'following_id', 'id');
    }
}

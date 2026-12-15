<?php

namespace app\common\model;

use support\Model;

/**
 * mo_comment_likes
 *
 * @property int|null $id
 * @property int|null $user_id
 * @property int|null $comment_id
 * @property string|null $created_at
 * @property-read \app\common\model\Comment|null $comment
 * @property-read \app\common\model\User|null $user
 */
class CommentLike extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'comment_likes';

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

    public function comment()
    {
        return $this->belongsTo(Comment::class, 'comment_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_comments
 *
 * @property int|null $id
 * @property int|null $user_id 评论用户ID
 * @property int|null $resource_id 资源ID
 * @property int|null $chapter_id 章节ID
 * @property int|null $parent_id 父评论ID
 * @property int|null $root_id 根评论ID
 * @property int|null $reply_to_user_id 回复目标用户ID
 * @property string|null $content 评论内容
 * @property int|null $like_count
 * @property int|null $reply_count
 * @property int|null $status 0待审核，1正常，2隐藏，3违规
 * @property int|null $is_top
 * @property string|null $ip_address
 * @property array|null $metadata @用户、话题等扩展信息
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\Comment|null $parent
 * @property-read \app\common\model\User|null $replyToUser
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\Comment|null $root
 * @property-read \app\common\model\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CommentLike> $commentLikes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $children
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $rootReplies
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $likedUsers
 */
class Comment extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'comments';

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
        'metadata' => 'array',
    ];

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(Comment::class, 'parent_id', 'id');
    }

    public function commentLikes()
    {
        return $this->hasMany(CommentLike::class, 'comment_id', 'id');
    }

    public function likedUsers()
    {
        return $this->belongsToMany(User::class, 'comment_likes', 'comment_id', 'user_id');
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id', 'id');
    }

    public function replyToUser()
    {
        return $this->belongsTo(User::class, 'reply_to_user_id', 'id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function root()
    {
        return $this->belongsTo(Comment::class, 'root_id', 'id');
    }

    public function rootReplies()
    {
        return $this->hasMany(Comment::class, 'root_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

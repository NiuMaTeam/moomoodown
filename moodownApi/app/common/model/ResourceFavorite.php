<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_favorites
 *
 * @property int|null $id
 * @property int|null $user_id 用户ID
 * @property int|null $resource_id 资源ID
 * @property string|null $folder_name 收藏夹名称
 * @property string|null $created_at
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\User|null $user
 */
class ResourceFavorite extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_favorites';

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

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

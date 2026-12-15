<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_shares
 *
 * @property int|null $id
 * @property int|null $user_id
 * @property int|null $resource_id
 * @property string|null $channel link、qq、wechat、weibo、qrcode
 * @property string|null $ip_address
 * @property string|null $created_at
 * @property-read \app\common\model\Resource|null $resource
 * @property-read \app\common\model\User|null $user
 */
class ResourceShare extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_shares';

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

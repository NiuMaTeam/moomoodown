<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_user_auth_accounts
 *
 * @property int|null $id 记录ID
 * @property int|null $user_id 用户ID
 * @property string|null $provider 登录平台：qq、wechat、github等
 * @property string|null $provider_user_id 第三方平台用户唯一ID
 * @property string|null $union_id 第三方开放平台UnionID
 * @property string|null $provider_nickname 第三方昵称
 * @property int|null $provider_avatar_file_id
 * @property string|null $access_token 加密后的访问令牌
 * @property string|null $refresh_token 加密后的刷新令牌
 * @property string|null $token_expires_at 令牌过期时间
 * @property array|null $provider_data 第三方平台扩展数据
 * @property string|null $created_at 绑定时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 解绑时间
 * @property-read \app\common\model\File|null $providerAvatarFile
 * @property-read \app\common\model\User|null $user
 */
class UserAuthAccount extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_auth_accounts';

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
        'token_expires_at' => 'datetime',
        'provider_data' => 'array',
    ];

    public function providerAvatarFile()
    {
        return $this->belongsTo(File::class, 'provider_avatar_file_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

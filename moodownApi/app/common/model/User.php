<?php

namespace app\common\model;

use app\common\service\PinyinService;
use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_users
 *
 * @property int|null $id 用户ID
 * @property string|null $username 用户名
 * @property string|null $password_hash 密码哈希，第三方登录用户可为空
 * @property string|null $nickname 用户昵称
 * @property int|null $avatar_file_id
 * @property string|null $email 邮箱
 * @property string|null $mobile 手机号
 * @property string|null $email_verified_at 邮箱验证时间
 * @property string|null $mobile_verified_at 手机号验证时间
 * @property int|null $gender 性别：0未知，1男，2女
 * @property string|null $birthday 生日
 * @property string|null $bio 个人简介
 * @property int|null $status 状态：0禁用，1正常，2注销
 * @property string|null $register_source 注册来源：web、qq、wechat等
 * @property string|null $register_ip 注册IP
 * @property string|null $last_login_ip 最后登录IP
 * @property string|null $last_login_at 最后登录时间
 * @property string|null $password_changed_at 密码最后修改时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $avatarFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CommentLike> $commentLikes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $replyToUserComments
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $comments
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\EmailSendLog> $emailSendLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\EmailVerificationCode> $emailVerificationCodes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\File> $files
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\MembershipOrder> $membershipOrders
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Notification> $notifications
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Order> $orders
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\PaymentRecord> $paymentRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\RefundRecord> $refundRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Report> $reports
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceDownloadLog> $resourceDownloadLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceFavorite> $resourceFavorites
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceLike> $resourceLikes
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceRating> $resourceRatings
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceShare> $resourceShares
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceView> $resourceViews
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $resources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\SearchLog> $searchLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserAuthAccount> $userAuthAccounts
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserChapterEntitlement> $userChapterEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserFeedback> $userFeedback
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserFollow> $followingRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserFollow> $followerRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $followings
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\User> $followers
 * @property-read \app\common\model\UserGrowthAccount|null $userGrowthAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserGrowthLog> $userGrowthLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserLoginLog> $userLoginLogs
 * @property-read \app\common\model\UserMembership|null $userMembership
 * @property-read \app\common\model\UserPointAccount|null $userPointAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserPointLog> $userPointLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingHistory> $userReadingHistory
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserReadingProgress> $userReadingProgress
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserResourceEntitlement> $userResourceEntitlements
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserSession> $userSessions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserSignIn> $userSignIns
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserWalletLog> $userWalletLogs
 * @property-read \app\common\model\UserWallet|null $userWallet
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Comment> $likedComments
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $likedResources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $favoriteResources
 */
class User extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users';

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

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'birthday' => 'date',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
    ];

    /**
     * 昵称变更时同步拼音索引，保证 @提及 能用拼音/首字母搜到中文昵称。
     */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (!$user->isDirty('nickname') && (string)$user->pinyin !== '') return;
            PinyinService::applyTo($user, (string)$user->nickname);
        });
    }

    public function avatarFile()
    {
        return $this->belongsTo(File::class, 'avatar_file_id', 'id');
    }

    public function profileBannerFile()
    {
        return $this->belongsTo(File::class, 'profile_banner_file_id', 'id');
    }

    public function adminRoles()
    {
        return $this->belongsToMany(AdminRole::class, 'admin_user_roles', 'user_id', 'role_id');
    }

    public function verificationApplications()
    {
        return $this->hasMany(UserVerificationApplication::class, 'user_id');
    }

    public function commentLikes()
    {
        return $this->hasMany(CommentLike::class, 'user_id', 'id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id', 'id');
    }

    public function emailSendLogs()
    {
        return $this->hasMany(EmailSendLog::class, 'user_id', 'id');
    }

    public function emailVerificationCodes()
    {
        return $this->hasMany(EmailVerificationCode::class, 'user_id', 'id');
    }

    public function favoriteResources()
    {
        return $this->belongsToMany(Resource::class, 'resource_favorites', 'user_id', 'resource_id');
    }

    public function files()
    {
        return $this->hasMany(File::class, 'user_id', 'id');
    }

    public function followerRecords()
    {
        return $this->hasMany(UserFollow::class, 'following_id', 'id');
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id');
    }

    public function followingRecords()
    {
        return $this->hasMany(UserFollow::class, 'follower_id', 'id');
    }

    public function followings()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id');
    }

    public function likedComments()
    {
        return $this->belongsToMany(Comment::class, 'comment_likes', 'user_id', 'comment_id');
    }

    public function likedResources()
    {
        return $this->belongsToMany(Resource::class, 'resource_likes', 'user_id', 'resource_id');
    }

    public function membershipOrders()
    {
        return $this->hasMany(MembershipOrder::class, 'user_id', 'id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function paymentRecords()
    {
        return $this->hasMany(PaymentRecord::class, 'user_id', 'id');
    }

    public function refundRecords()
    {
        return $this->hasMany(RefundRecord::class, 'user_id', 'id');
    }

    public function replyToUserComments()
    {
        return $this->hasMany(Comment::class, 'reply_to_user_id', 'id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'user_id', 'id');
    }

    public function resourceDownloadLogs()
    {
        return $this->hasMany(ResourceDownloadLog::class, 'user_id', 'id');
    }

    public function resourceFavorites()
    {
        return $this->hasMany(ResourceFavorite::class, 'user_id', 'id');
    }

    public function resourceLikes()
    {
        return $this->hasMany(ResourceLike::class, 'user_id', 'id');
    }

    public function resourceRatings()
    {
        return $this->hasMany(ResourceRating::class, 'user_id', 'id');
    }

    public function resourceShares()
    {
        return $this->hasMany(ResourceShare::class, 'user_id', 'id');
    }

    public function resourceViews()
    {
        return $this->hasMany(ResourceView::class, 'user_id', 'id');
    }

    public function resources()
    {
        return $this->hasMany(Resource::class, 'user_id', 'id');
    }

    public function searchLogs()
    {
        return $this->hasMany(SearchLog::class, 'user_id', 'id');
    }

    public function userAuthAccounts()
    {
        return $this->hasMany(UserAuthAccount::class, 'user_id', 'id');
    }

    public function userChapterEntitlements()
    {
        return $this->hasMany(UserChapterEntitlement::class, 'user_id', 'id');
    }

    public function userFeedback()
    {
        return $this->hasMany(UserFeedback::class, 'user_id', 'id');
    }

    public function userGrowthAccount()
    {
        return $this->hasOne(UserGrowthAccount::class, 'user_id', 'id');
    }

    public function userGrowthLogs()
    {
        return $this->hasMany(UserGrowthLog::class, 'user_id', 'id');
    }

    public function userLoginLogs()
    {
        return $this->hasMany(UserLoginLog::class, 'user_id', 'id');
    }

    public function userMembership()
    {
        return $this->hasOne(UserMembership::class, 'user_id', 'id');
    }

    public function userPointAccount()
    {
        return $this->hasOne(UserPointAccount::class, 'user_id', 'id');
    }

    public function userPointLogs()
    {
        return $this->hasMany(UserPointLog::class, 'user_id', 'id');
    }

    public function userReadingHistory()
    {
        return $this->hasMany(UserReadingHistory::class, 'user_id', 'id');
    }

    public function userReadingProgress()
    {
        return $this->hasMany(UserReadingProgress::class, 'user_id', 'id');
    }

    public function userResourceEntitlements()
    {
        return $this->hasMany(UserResourceEntitlement::class, 'user_id', 'id');
    }

    public function userSessions()
    {
        return $this->hasMany(UserSession::class, 'user_id', 'id');
    }

    public function userSignIns()
    {
        return $this->hasMany(UserSignIn::class, 'user_id', 'id');
    }

    public function userWallet()
    {
        return $this->hasOne(UserWallet::class, 'user_id', 'id');
    }

    public function userWalletLogs()
    {
        return $this->hasMany(UserWalletLog::class, 'user_id', 'id');
    }
}

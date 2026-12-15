<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_admin_users
 *
 * @property int|null $id 管理员ID
 * @property int|null $user_id 关联统一用户ID
 * @property string|null $username 登录用户名
 * @property string|null $password_hash 密码哈希
 * @property string|null $nickname 管理员昵称
 * @property int|null $avatar_file_id
 * @property string|null $email 邮箱
 * @property string|null $mobile 手机号
 * @property int|null $status 状态：0禁用，1正常
 * @property int|null $is_super 是否超级管理员：0否，1是
 * @property string|null $last_login_ip 最后登录IP
 * @property string|null $last_login_at 最后登录时间
 * @property string|null $password_changed_at 密码最后修改时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $avatarFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\AdminLoginLog> $adminAdminLoginLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\AdminOperationLog> $adminAdminOperationLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\AdminSession> $adminAdminSessions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Banner> $createdBanners
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Config> $updatedConfig
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ConfigLog> $adminConfigLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\File> $adminFiles
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Notice> $createdNotices
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\RefundRecord> $processedRefundRecords
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Report> $processedReports
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceAuditLog> $adminResourceAuditLogs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\ResourceVersion> $createdResourceVersions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\Resource> $adminResources
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\TemplateVersion> $createdTemplateVersions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\TemplateVersion> $publishedTemplateVersions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\UserFeedback> $processedUserFeedback
 */
class AdminUser extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'admin_users';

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
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
    ];

    public function adminAdminLoginLogs()
    {
        return $this->hasMany(AdminLoginLog::class, 'admin_id', 'id');
    }

    public function publicUser()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function adminAdminOperationLogs()
    {
        return $this->hasMany(AdminOperationLog::class, 'admin_id', 'id');
    }

    public function adminAdminSessions()
    {
        return $this->hasMany(AdminSession::class, 'admin_id', 'id');
    }

    public function adminConfigLogs()
    {
        return $this->hasMany(ConfigLog::class, 'admin_id', 'id');
    }

    public function adminFiles()
    {
        return $this->hasMany(File::class, 'admin_id', 'id');
    }

    public function adminResourceAuditLogs()
    {
        return $this->hasMany(ResourceAuditLog::class, 'admin_id', 'id');
    }

    public function adminResources()
    {
        return $this->hasMany(Resource::class, 'admin_id', 'id');
    }

    public function avatarFile()
    {
        return $this->belongsTo(File::class, 'avatar_file_id', 'id');
    }

    public function createdBanners()
    {
        return $this->hasMany(Banner::class, 'created_by', 'id');
    }

    public function createdNotices()
    {
        return $this->hasMany(Notice::class, 'created_by', 'id');
    }

    public function createdResourceVersions()
    {
        return $this->hasMany(ResourceVersion::class, 'created_by', 'id');
    }

    public function createdTemplateVersions()
    {
        return $this->hasMany(TemplateVersion::class, 'created_by', 'id');
    }

    public function processedRefundRecords()
    {
        return $this->hasMany(RefundRecord::class, 'processed_by', 'id');
    }

    public function processedReports()
    {
        return $this->hasMany(Report::class, 'processed_by', 'id');
    }

    public function processedUserFeedback()
    {
        return $this->hasMany(UserFeedback::class, 'processed_by', 'id');
    }

    public function publishedTemplateVersions()
    {
        return $this->hasMany(TemplateVersion::class, 'published_by', 'id');
    }

    public function updatedConfig()
    {
        return $this->hasMany(Config::class, 'updated_by', 'id');
    }
}

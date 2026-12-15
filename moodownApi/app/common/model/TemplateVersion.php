<?php

namespace app\common\model;

use support\Model;

/**
 * mo_template_versions
 *
 * @property int|null $id 模板版本ID
 * @property int|null $template_id 模板ID
 * @property int|null $version_no 版本号
 * @property string|null $version_name 版本名称
 * @property array|null $config_data 模板完整配置数据
 * @property string|null $change_summary 变更说明
 * @property int|null $status 状态：0草稿，1已发布，2已废弃
 * @property int|null $created_by 创建管理员ID
 * @property int|null $published_by 发布管理员ID
 * @property string|null $published_at 发布时间
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $createdBy
 * @property-read \app\common\model\AdminUser|null $publishedBy
 * @property-read \app\common\model\Template|null $template
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $detailTemplateVersionCategoryDisplayConfigs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $listTemplateVersionCategoryDisplayConfigs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $readerTemplateVersionCategoryDisplayConfigs
 */
class TemplateVersion extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'template_versions';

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
        'config_data' => 'array',
        'published_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(AdminUser::class, 'created_by', 'id');
    }

    public function detailTemplateVersionCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'detail_template_version_id', 'id');
    }

    public function listTemplateVersionCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'list_template_version_id', 'id');
    }

    public function publishedBy()
    {
        return $this->belongsTo(AdminUser::class, 'published_by', 'id');
    }

    public function readerTemplateVersionCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'reader_template_version_id', 'id');
    }

    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id', 'id');
    }
}

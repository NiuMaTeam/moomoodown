<?php

namespace app\common\model;

use support\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * mo_templates
 *
 * @property int|null $id 模板ID
 * @property string|null $code 模板唯一代码
 * @property string|null $name 模板名称
 * @property string|null $template_type 模板类型：list、detail、reader、home、user_center
 * @property string|null $render_component 前端渲染组件标识
 * @property string|null $description 模板说明
 * @property int|null $preview_file_id
 * @property array|null $supported_content_types 支持的内容类型数组
 * @property array|null $config_schema 模板可配置字段结构
 * @property array|null $default_config 模板默认配置
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $is_system 是否系统内置模板：0否，1是
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property string|null $deleted_at 软删除时间
 * @property-read \app\common\model\File|null $previewFile
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $detailTemplateCategoryDisplayConfigs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $listTemplateCategoryDisplayConfigs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\CategoryDisplayConfig> $readerTemplateCategoryDisplayConfigs
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \app\common\model\TemplateVersion> $templateVersions
 */
class Template extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'templates';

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
        'supported_content_types' => 'array',
        'config_schema' => 'array',
        'default_config' => 'array',
    ];

    public function detailTemplateCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'detail_template_id', 'id');
    }

    public function listTemplateCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'list_template_id', 'id');
    }

    public function previewFile()
    {
        return $this->belongsTo(File::class, 'preview_file_id', 'id');
    }

    public function readerTemplateCategoryDisplayConfigs()
    {
        return $this->hasMany(CategoryDisplayConfig::class, 'reader_template_id', 'id');
    }

    public function templateVersions()
    {
        return $this->hasMany(TemplateVersion::class, 'template_id', 'id');
    }
}

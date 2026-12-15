<?php

namespace app\common\model;

use support\Model;

/**
 * mo_resource_contents
 *
 * @property int|null $id 内容ID
 * @property int|null $resource_id 资源ID
 * @property string|null $introduction 资源详细介绍
 * @property string|null $content 主要正文内容
 * @property string|null $installation 安装或部署说明
 * @property string|null $usage_instructions 使用说明
 * @property string|null $system_requirements 系统要求
 * @property string|null $changelog 更新日志
 * @property string|null $purchase_notice 购买须知
 * @property string|null $download_notice 下载说明
 * @property string|null $editor_type 编辑器格式：html、markdown、json
 * @property array|null $content_blocks 结构化内容区块
 * @property array|null $toc_data 内容目录数据
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\Resource|null $resource
 */
class ResourceContent extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'resource_contents';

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
        'content_blocks' => 'array',
        'toc_data' => 'array',
    ];

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id', 'id');
    }
}

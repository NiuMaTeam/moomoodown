<?php

namespace app\common\model;

use support\Model;

/**
 * mo_notices
 *
 * @property int|null $id 公告ID
 * @property string|null $title 公告标题
 * @property string|null $content 公告内容
 * @property int|null $image_file_id 公告图片文件ID
 * @property string|null $button_text 按钮文字，为空不显示按钮
 * @property string|null $button_url 按钮跳转地址
 * @property int|null $status 状态：0禁用，1启用
 * @property int|null $sort 排序值，数值越小越优先
 * @property int|null $is_forced 是否强制公告
 * @property int|null $allow_snooze 是否允许一段时间内不再提示
 * @property int|null $snooze_days 不再提示天数
 * @property string|null $started_at 开始展示时间，为空不限制
 * @property string|null $ended_at 结束展示时间，为空不限制
 * @property int|null $created_by 创建管理员ID
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\AdminUser|null $createdBy
 * @property-read \app\common\model\File|null $imageFile
 */
class Notice extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notices';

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
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'is_forced' => 'integer',
        'allow_snooze' => 'integer',
        'snooze_days' => 'integer',
    ];

    public function createdBy()
    {
        return $this->belongsTo(AdminUser::class, 'created_by', 'id');
    }

    public function imageFile()
    {
        return $this->belongsTo(File::class, 'image_file_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_serial_chapter_images
 *
 * @property int|null $id 漫画图片ID
 * @property int|null $chapter_id 章节ID
 * @property int|null $file_id 漫画图片文件ID
 * @property int|null $page_no 页码
 * @property int|null $width 展示宽度缓存
 * @property int|null $height 展示高度缓存
 * @property int|null $is_preview 是否允许未购买用户预览：0否，1是
 * @property int|null $sort 排序值
 * @property string|null $created_at 创建时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 * @property-read \app\common\model\File|null $file
 */
class SerialChapterImage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serial_chapter_images';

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

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }

    public function file()
    {
        return $this->belongsTo(File::class, 'file_id', 'id');
    }
}

<?php

namespace app\common\model;

use support\Model;

/**
 * mo_serial_chapter_contents
 *
 * @property int|null $id 正文ID
 * @property int|null $chapter_id 章节ID
 * @property string|null $content 小说章节正文
 * @property string|null $editor_type 内容格式：html、markdown、text
 * @property array|null $content_blocks 结构化内容区块
 * @property string|null $created_at 创建时间
 * @property string|null $updated_at 更新时间
 * @property-read \app\common\model\SerialChapter|null $chapter
 */
class SerialChapterContent extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'serial_chapter_contents';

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
    ];

    public function chapter()
    {
        return $this->belongsTo(SerialChapter::class, 'chapter_id', 'id');
    }
}

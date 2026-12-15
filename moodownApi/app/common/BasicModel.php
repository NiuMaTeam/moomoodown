<?php

namespace app\common;

use support\Model;

/**
 * 可选模型基类（业务模型默认直接继承 support\Model，不必继承本类）。
 */
class BasicModel extends Model
{
    public $timestamps = true;

    protected $dateFormat = 'Y-m-d H:i:s';

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}

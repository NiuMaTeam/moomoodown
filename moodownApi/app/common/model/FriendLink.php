<?php

namespace app\common\model;

use support\Model;

class FriendLink extends Model
{
    protected $table = 'friend_links';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $guarded = [];

    protected $casts = [
        'status' => 'integer',
        'sort' => 'integer',
        'nofollow' => 'integer',
    ];

    public function logoFile()
    {
        return $this->belongsTo(File::class, 'logo_file_id', 'id');
    }
}

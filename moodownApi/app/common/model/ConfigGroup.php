<?php
namespace app\common\model;
use support\Model;
class ConfigGroup extends Model
{
    protected $table = 'config_groups';
    protected $guarded = [];
    public $timestamps = true;
}

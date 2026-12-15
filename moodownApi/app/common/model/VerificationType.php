<?php
namespace app\common\model;
use support\Model;
class VerificationType extends Model
{
    protected $table = 'verification_types';
    protected $guarded = [];
    protected $casts = ['status'=>'integer','sort'=>'integer'];
    public function iconFile(){ return $this->belongsTo(File::class, 'icon_file_id'); }
    public function applications(){ return $this->hasMany(UserVerificationApplication::class, 'verification_type_id'); }
}

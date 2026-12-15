<?php
namespace app\common\model;
use support\Model;
class UserVerificationApplication extends Model
{
    protected $table = 'user_verification_applications';
    protected $guarded = [];
    protected $casts = ['reviewed_at'=>'datetime'];
    public function user(){ return $this->belongsTo(User::class, 'user_id'); }
    public function type(){ return $this->belongsTo(VerificationType::class, 'verification_type_id'); }
}

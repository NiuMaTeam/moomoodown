<?php
namespace app\common\model;
use support\Model;
class PaymentOrder extends Model
{
    protected $table='payment_orders'; protected $guarded=[]; public $timestamps=true;
    protected $casts=['amount'=>'decimal:2','callback_data'=>'array','paid_at'=>'datetime','expired_at'=>'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

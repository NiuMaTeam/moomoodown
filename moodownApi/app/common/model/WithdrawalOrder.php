<?php
namespace app\common\model;
use support\Model;
class WithdrawalOrder extends Model { protected $table='withdrawal_orders';protected $guarded=[];public $timestamps=true;protected $casts=['amount'=>'decimal:2','fee'=>'decimal:2','received_amount'=>'decimal:2']; }

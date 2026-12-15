<?php
namespace app\api\payment\service;
use app\api\support\ApiPresenter;
use app\common\model\UserPointAccount;
use app\common\model\UserPointLog;
use Carbon\Carbon;use app\common\BasicService;use app\common\exception\BusinessException;use app\common\model\{MembershipOrder,Order,OrderItem,PaymentOrder,Resource,UserMembership,UserResourceEntitlement,UserWallet,UserWalletLog,UserWithdrawAccount,WithdrawalOrder};use app\common\service\{ConfigService,ResourcePricingService};use app\api\payment\plugin\AlipayPublicKeyModePlugin;use support\Db;use support\Log;use support\Request;use Yansongda\Pay\Pay;use Yansongda\Artful\Plugin\ParserPlugin;use Yansongda\Pay\Plugin\Alipay\V2\{StartPlugin,FormatPayloadBizContentPlugin,AddPayloadSignaturePlugin,AddRadarPlugin,ResponsePlugin,ResponseHtmlPlugin,VerifySignaturePlugin};
class PaymentService extends BasicService
{
    public function createMembership(int $uid,int $levelId,string $clientType='pc'):array
    {
        $level=\app\common\model\MembershipLevel::query()->where('status',1)->find($levelId);if(!$level)throw new BusinessException('会员档位不存在',40440);
        $domain=MembershipOrder::query()->create(['order_no'=>'VIP'.date('ymdHis').random_int(1000,9999),'user_id'=>$uid,'membership_level_id'=>$levelId,'membership_name'=>$level->name,'duration_days'=>$level->duration_days,'original_amount'=>$level->original_price?:$level->price,'discount_amount'=>0,'pay_amount'=>$level->price,'pay_type'=>'alipay','pay_status'=>0,'remark'=>'支付宝会员订单']);
        return $this->createPaymentOrder($uid,'membership',(int)$domain->id,'开通'.$level->name,(float)$level->price,$clientType);
    }
    public function createRecharge(int $uid,float $amount,string $clientType='pc'):array{return $this->createPaymentOrder($uid,'recharge',null,'账户余额充值',round($amount,2),$clientType);}
    public function createResourcePurchase(int $uid, int $resourceId, string $clientType = 'pc', string $payMethod = 'alipay'): array
    {
        $resource = Resource::query()->where('status', 2)->find($resourceId);
        if (!$resource) throw new BusinessException('资源不存在或未发布', 40443);

        $owned = UserResourceEntitlement::query()
            ->where('user_id', $uid)->where('resource_id', $resourceId)->where('status', 1)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', date('Y-m-d H:i:s')))
            ->exists();
        if ($owned) throw new BusinessException('您已拥有该资源，无需重复购买', 42282);

        $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
        $policy = is_array($extra['download_policy'] ?? null) ? $extra['download_policy'] : [];
        if (!empty($policy['enabled'])) {
            if ($payMethod === 'points') {
                if (empty($policy['vip_points_enabled']) || (int)$resource->points_price <= 0) {
                    throw new BusinessException('当前账号不能使用积分兑换该资源', 42283);
                }
                return $this->redeemResourceWithPoints($uid, $resource, (int)$resource->points_price);
            }
            if (!empty($policy['vip_points_enabled']) && empty($policy['vip_cash_allowed'])) {
                throw new BusinessException('登录用户请使用积分兑换该资源', 42284);
            }
            if (empty($policy['cash_enabled']) || (float)$resource->price <= 0) {
                throw new BusinessException('该资源未开放现金购买', 42285);
            }
        }

        $quote = (new ResourcePricingService())->quote($resource, $uid);
        $order = Db::transaction(function () use ($uid, $resource, $quote) {
            $order = Order::query()->create([
                'order_no' => 'RS'.date('ymdHis').random_int(100000, 999999),
                'user_id' => $uid, 'order_type' => 'resource', 'status' => 0, 'payment_status' => 0,
                'original_amount' => $quote['original_amount'], 'discount_amount' => $quote['discount_amount'],
                'points_deduction_amount' => 0, 'balance_paid_amount' => 0,
                'online_paid_amount' => $quote['pay_amount'], 'pay_amount' => $quote['pay_amount'],
                'refunded_amount' => 0, 'currency' => 'CNY',
                'expired_at' => Carbon::now()->addMinutes(max(5, (new ConfigService())->getInt('payment.order_expire_minutes', 30))),
            ]);
            OrderItem::query()->create([
                'order_id' => $order->id, 'item_type' => 'resource', 'resource_id' => $resource->id,
                'resource_version_id' => null, 'target_id' => $resource->id, 'item_title' => $resource->title,
                'item_cover_file_id' => $resource->cover_file_id ?: null, 'version_name' => $resource->version_name,
                'unit_price' => $quote['original_amount'], 'quantity' => 1,
                'original_amount' => $quote['original_amount'], 'discount_amount' => $quote['discount_amount'],
                'pay_amount' => $quote['pay_amount'], 'refunded_amount' => 0, 'access_duration_days' => 0,
                'item_snapshot' => ['resource_id'=>(int)$resource->id,'title'=>(string)$resource->title,'pricing'=>$quote],
            ]);
            return $order;
        });

        if ((float)$quote['pay_amount'] <= 0) {
            Db::transaction(function () use ($order) {
                $locked = Order::query()->lockForUpdate()->find($order->id);
                $this->activateResourceOrder($locked);
            });
            return ['order_no'=>$order->order_no,'status'=>1,'mode'=>'free','quote'=>$quote];
        }

        if ($payMethod === 'balance') {
            Db::transaction(function () use ($uid, $order, $quote) {
                $wallet = UserWallet::query()->where('user_id', $uid)->lockForUpdate()->first();
                $amount = (float)$quote['pay_amount'];
                if (!$wallet || (float)$wallet->balance < $amount) throw new BusinessException('账户余额不足', 42274);
                $before = (float)$wallet->balance;
                $wallet->balance = $before - $amount;
                $wallet->version = (int)$wallet->version + 1;
                $wallet->save();
                UserWalletLog::query()->create([
                    'user_id'=>$uid,'wallet_id'=>$wallet->id,'transaction_no'=>'RP'.date('ymdHis').random_int(1000,9999),
                    'business_type'=>'resource_purchase','business_id'=>(string)$order->id,'change_type'=>2,'amount'=>$amount,
                    'balance_before'=>$before,'balance_after'=>$wallet->balance,'frozen_before'=>$wallet->frozen_balance,
                    'frozen_after'=>$wallet->frozen_balance,'remark'=>'购买资源','operator_type'=>'user','operator_id'=>$uid,
                ]);
                $locked = Order::query()->lockForUpdate()->find($order->id);
                $locked->balance_paid_amount = $amount;
                $locked->online_paid_amount = 0;
                $this->activateResourceOrder($locked);
            });
            $balance = (float)(UserWallet::query()->where('user_id', $uid)->value('balance') ?? 0);
            return ['order_no'=>$order->order_no,'status'=>1,'mode'=>'balance','quote'=>$quote,'balance'=>$balance];
        }

        $payment = $this->createPaymentOrder($uid, 'resource', (int)$order->id, '购买资源：'.$resource->title, (float)$quote['pay_amount'], $clientType);
        $payment['resource_order_no'] = $order->order_no;
        $payment['quote'] = $quote;
        return $payment;
    }

    private function redeemResourceWithPoints(int $uid, Resource $resource, int $points): array
    {
        return Db::transaction(function () use ($uid, $resource, $points) {
            $account = UserPointAccount::query()->where('user_id', $uid)->lockForUpdate()->first();
            if (!$account || (int)$account->status !== 1) throw new BusinessException('积分账户不可用', 42286);
            if ((int)$account->points < $points) throw new BusinessException('积分不足，还需要 '.($points-(int)$account->points).' 积分', 42287);

            $order = Order::query()->create([
                'order_no'=>'RP'.date('ymdHis').random_int(100000,999999),'user_id'=>$uid,
                'order_type'=>'resource','status'=>2,'payment_status'=>2,'original_amount'=>0,
                'discount_amount'=>0,'points_deduction_amount'=>0,'balance_paid_amount'=>0,
                'online_paid_amount'=>0,'pay_amount'=>0,'refunded_amount'=>0,'currency'=>'POINTS',
                'remark'=>'VIP 积分兑换 '.$points.' 积分','paid_at'=>Carbon::now(),'completed_at'=>Carbon::now(),
            ]);
            $item = OrderItem::query()->create([
                'order_id'=>$order->id,'item_type'=>'resource','resource_id'=>$resource->id,
                'resource_version_id'=>null,'target_id'=>$resource->id,'item_title'=>$resource->title,
                'item_cover_file_id'=>$resource->cover_file_id ?: null,'version_name'=>$resource->version_name,
                'unit_price'=>0,'quantity'=>1,'original_amount'=>0,'discount_amount'=>0,'pay_amount'=>0,
                'refunded_amount'=>0,'access_duration_days'=>0,
                'item_snapshot'=>['resource_id'=>(int)$resource->id,'title'=>(string)$resource->title,'points_price'=>$points,'payment_method'=>'points'],
            ]);
            $before = (int)$account->points;
            $account->points = $before - $points;
            $account->total_spent = (int)$account->total_spent + $points;
            $account->version = (int)$account->version + 1;
            $account->save();
            UserPointLog::query()->create([
                'user_id'=>$uid,'account_id'=>$account->id,'transaction_no'=>'PX'.date('ymdHis').random_int(1000,9999),
                'business_type'=>'exchange','business_id'=>(string)$order->id,'change_type'=>2,'points'=>$points,
                'points_before'=>$before,'points_after'=>$account->points,'frozen_before'=>$account->frozen_points,
                'frozen_after'=>$account->frozen_points,'remark'=>'VIP 积分兑换资源：'.$resource->title,
                'operator_type'=>'user','operator_id'=>$uid,
            ]);
            UserResourceEntitlement::query()->create([
                'user_id'=>$uid,'resource_id'=>$resource->id,'resource_version_id'=>null,'order_id'=>$order->id,
                'order_item_id'=>$item->id,'source_type'=>'points','access_scope'=>'all_versions','status'=>1,
                'started_at'=>Carbon::now(),'expires_at'=>null,'remark'=>'VIP 积分兑换授权',
                'metadata'=>['order_no'=>$order->order_no,'points'=>$points],
            ]);
            return ['order_no'=>$order->order_no,'status'=>1,'mode'=>'points','points_spent'=>$points,'points_balance'=>(int)$account->points];
        });
    }
    private function createPaymentOrder(int $uid,string $type,?int $businessId,string $subject,float $amount,string $clientType):array
    {
        $this->assertEnabled();$no='PAY'.date('ymdHis').random_int(100000,999999);$minutes=max(5,(new ConfigService)->getInt('payment.order_expire_minutes',30));
        PaymentOrder::query()->create(['order_no'=>$no,'user_id'=>$uid,'business_type'=>$type,'business_id'=>$businessId,'subject'=>$subject,'amount'=>$amount,'currency'=>'CNY','channel'=>'alipay','status'=>0,'expired_at'=>Carbon::now()->addMinutes($minutes)]);
        $order=['out_trade_no'=>$no,'total_amount'=>number_format($amount,2,'.',''),'subject'=>$subject];
        $alipay=$this->alipay();
        if($clientType==='mobile'){$response=$alipay->pay($this->h5Plugins(),$order);return ['order_no'=>$no,'status'=>0,'mode'=>'h5','payment_html'=>(string)$response->getBody()];}
        $result=$alipay->pay($this->scanPlugins(),$order);$qr=(string)$result->get('qr_code','');if($qr===''){$safe=['order_no'=>$no,'code'=>$result->get('code'),'msg'=>$result->get('msg'),'sub_code'=>$result->get('sub_code'),'sub_msg'=>$result->get('sub_msg')];Log::error('payment.alipay.scan_failed',$safe);$detail=(string)($safe['sub_msg']?:$safe['msg']?:'支付宝未返回付款二维码');throw new BusinessException('支付宝下单失败：'.$detail,50261);}
        return ['order_no'=>$no,'status'=>0,'mode'=>'qr','qr_code'=>$qr,'expires_in'=>$minutes*60];
    }
    public function status(int $uid,string $no):array{$o=PaymentOrder::query()->where('user_id',$uid)->where('order_no',$no)->first();if(!$o)throw new BusinessException('支付订单不存在',40460);if((int)$o->status===0&&$o->expired_at&&$o->expired_at->lte(Carbon::now())){$this->closeExpiredPaymentOrder((int)$o->id);$o->refresh();}return ['order_no'=>$no,'status'=>(int)$o->status,'paid_at'=>$o->paid_at?->format('Y-m-d H:i:s'),'expired_at'=>$o->expired_at?->format('Y-m-d H:i:s')];}

    public function closeExpiredPaymentOrder(int $paymentOrderId): bool
    {
        $payment = PaymentOrder::query()->find($paymentOrderId);
        if (!$payment || (int)$payment->status !== 0 || !$payment->expired_at || $payment->expired_at->gt(Carbon::now())) return false;

        try {
            $result = $this->alipay()->pay($this->closePlugins(), ['out_trade_no'=>(string)$payment->order_no]);
            $code = (string)$result->get('code', '');
            $subCode = (string)$result->get('sub_code', '');
            if ($code !== '10000' && $subCode !== 'ACQ.TRADE_NOT_EXIST') {
                Log::warning('payment.lifecycle.gateway_not_closed', ['order_no'=>$payment->order_no,'code'=>$code,'sub_code'=>$subCode,'sub_msg'=>$result->get('sub_msg')]);
                return false;
            }
        } catch (\Throwable $e) {
            Log::warning('payment.lifecycle.gateway_close_error', ['order_no'=>$payment->order_no,'message'=>$e->getMessage()]);
            return false;
        }

        return Db::transaction(function () use ($paymentOrderId) {
            $locked = PaymentOrder::query()->lockForUpdate()->find($paymentOrderId);
            if (!$locked || (int)$locked->status !== 0 || !$locked->expired_at || $locked->expired_at->gt(Carbon::now())) return false;
            OrderLifecycleService::closeLocal($locked);
            return true;
        });
    }
    public function account(int $uid,int $page=1,int $pageSize=10):array
    {
        $wallet=UserWallet::query()->firstOrCreate(['user_id'=>$uid],['balance'=>0,'frozen_balance'=>0,'status'=>1,'version'=>0]);
        $account=UserWithdrawAccount::query()->where('user_id',$uid)->where('channel','alipay')->first();$c=new ConfigService;$c->refresh();
        $page=max(1,$page);$pageSize=max(1,min(50,$pageSize));
        $paymentQuery=PaymentOrder::query()->where('user_id',$uid);$paymentTotal=(clone $paymentQuery)->count();
        $payments=$paymentQuery->latest('id')->forPage($page,$pageSize)->get()->map(fn($x)=>['order_no'=>$x->order_no,'type'=>$x->business_type,'subject'=>$x->subject,'amount'=>(float)$x->amount,'status'=>(int)$x->status,'created_at'=>(string)$x->created_at])->all();
        $withdrawalQuery=WithdrawalOrder::query()->where('user_id',$uid);$withdrawalTotal=(clone $withdrawalQuery)->count();
        $withdrawals=$withdrawalQuery->latest('id')->forPage($page,$pageSize)->get()->map(fn($x)=>['order_no'=>$x->order_no,'amount'=>(float)$x->amount,'fee'=>(float)$x->fee,'received_amount'=>(float)$x->received_amount,'status'=>(int)$x->status,'created_at'=>(string)$x->created_at])->all();
        $walletLogQuery=UserWalletLog::query()->where('user_id',$uid);$walletLogTotal=(clone $walletLogQuery)->count();
        $walletLogs=$walletLogQuery->latest('id')->forPage($page,$pageSize)->get()->map(fn($x)=>['transaction_no'=>$x->transaction_no,'business_type'=>$x->business_type,'change_type'=>(int)$x->change_type,'amount'=>(float)$x->amount,'balance_after'=>(float)$x->balance_after,'remark'=>$x->remark,'created_at'=>(string)$x->created_at])->all();
        $pointAccount=\app\common\model\UserPointAccount::query()->where('user_id',$uid)->first();
        $pointLogQuery=\app\common\model\UserPointLog::query()->where('user_id',$uid);$pointLogTotal=(clone $pointLogQuery)->count();
        $pointLogs=$pointLogQuery->latest('id')->forPage($page,$pageSize)->get()->map(fn($x)=>['transaction_no'=>$x->transaction_no,'business_type'=>$x->business_type,'change_type'=>(int)$x->change_type,'points'=>(int)$x->points,'points_after'=>(int)$x->points_after,'remark'=>$x->remark,'created_at'=>(string)$x->created_at])->all();
        $pages=fn(int $total)=>['page'=>$page,'page_size'=>$pageSize,'total'=>$total,'total_pages'=>max(1,(int)ceil($total/$pageSize))];
        return ['wallet'=>['balance'=>(float)$wallet->balance,'frozen_balance'=>(float)$wallet->frozen_balance],'points'=>['balance'=>(int)($pointAccount?->points??0),'frozen'=>(int)($pointAccount?->frozen_points??0)],'withdraw'=>['enabled'=>$c->getBool('payment.withdraw_enabled'),'min_amount'=>(float)$c->getString('payment.withdraw_min_amount','10'),'fee_rate'=>(float)$c->getString('payment.withdraw_fee_rate','1'),'min_fee'=>(float)$c->getString('payment.withdraw_min_fee','0')],'alipay_account'=>$account?['account_name'=>$account->account_name,'account_no'=>$account->account_no]:null,'payment_orders'=>$payments,'wallet_logs'=>$walletLogs,'point_logs'=>$pointLogs,'withdrawal_orders'=>$withdrawals,'pagination'=>['payments'=>$pages($paymentTotal),'wallet'=>$pages($walletLogTotal),'points'=>$pages($pointLogTotal),'withdrawals'=>$pages($withdrawalTotal)]];
    }
    public function bindWithdrawAccount(int $uid,array $data):array
    {
        $account=UserWithdrawAccount::query()->updateOrCreate(['user_id'=>$uid,'channel'=>'alipay'],['account_name'=>trim($data['account_name']),'account_no'=>trim($data['account_no'])]);
        return ['account_name'=>$account->account_name,'account_no'=>$account->account_no];
    }
    public function withdraw(int $uid,float $amount,string $remark=''):array
    {
        $c=new ConfigService;$c->refresh();if(!$c->getBool('payment.withdraw_enabled'))throw new BusinessException('提现功能暂未启用',42270);$amount=round($amount,2);$min=(float)$c->getString('payment.withdraw_min_amount','10');if($amount<$min)throw new BusinessException('单笔提现金额不能低于 ¥'.number_format($min,2),42271);
        $account=UserWithdrawAccount::query()->where('user_id',$uid)->where('channel','alipay')->first();if(!$account)throw new BusinessException('请先绑定支付宝账户',42272);$rate=max(0,(float)$c->getString('payment.withdraw_fee_rate','1'));$fee=max((float)$c->getString('payment.withdraw_min_fee','0'),round($amount*$rate/100,2));if($fee>=$amount)throw new BusinessException('提现金额必须大于手续费',42273);
        return Db::transaction(function()use($uid,$amount,$fee,$account,$remark){$wallet=UserWallet::query()->where('user_id',$uid)->lockForUpdate()->first();if(!$wallet||(float)$wallet->balance<$amount)throw new BusinessException('账户可用余额不足',42274);$before=(float)$wallet->balance;$frozen=(float)$wallet->frozen_balance;$wallet->balance=$before-$amount;$wallet->frozen_balance=$frozen+$amount;$wallet->version=(int)$wallet->version+1;$wallet->save();$order=WithdrawalOrder::query()->create(['order_no'=>'WD'.date('ymdHis').random_int(1000,9999),'user_id'=>$uid,'wallet_id'=>$wallet->id,'channel'=>'alipay','account_name'=>$account->account_name,'account_no'=>$account->account_no,'amount'=>$amount,'fee'=>$fee,'received_amount'=>$amount-$fee,'status'=>0,'remark'=>$remark]);UserWalletLog::query()->create(['user_id'=>$uid,'wallet_id'=>$wallet->id,'transaction_no'=>'WL'.date('ymdHis').random_int(1000,9999),'business_type'=>'withdraw','business_id'=>(string)$order->id,'change_type'=>2,'amount'=>$amount,'balance_before'=>$before,'balance_after'=>$before-$amount,'frozen_before'=>$frozen,'frozen_after'=>$frozen+$amount,'remark'=>'提交支付宝提现申请','operator_type'=>'user','operator_id'=>$uid]);return ['order_no'=>$order->order_no,'amount'=>$amount,'fee'=>$fee,'received_amount'=>$amount-$fee,'status'=>0];});
    }
    public function notify(Request $r):string
    {
        try{$data=$this->alipay()->callback($r->post());$a=$data->all();if(!in_array($a['trade_status']??'', ['TRADE_SUCCESS','TRADE_FINISHED'],true))return 'success';$this->complete((string)$a['out_trade_no'],(float)$a['total_amount'],(string)($a['trade_no']??''),$a);return 'success';}catch(\Throwable $e){return 'fail';}
    }
    public function returnUrl(Request $r):string{$base=rtrim((new ConfigService)->getString('payment.alipay_return_url',''),'/');return $base?:'/vip?payment=return';}
    private function complete(string $no,float $amount,string $tradeNo,array $callback):void
    {
        Db::transaction(function()use($no,$amount,$tradeNo,$callback){$o=PaymentOrder::query()->where('order_no',$no)->lockForUpdate()->first();if(!$o)throw new BusinessException('支付订单不存在',40460);if((int)$o->status===1)return;if((int)$o->status!==0){Log::critical('payment.callback.closed_order_paid',['order_no'=>$no,'status'=>(int)$o->status,'trade_no'=>$tradeNo]);throw new BusinessException('订单已关闭',42263);}if(abs((float)$o->amount-$amount)>0.001)throw new BusinessException('支付金额不匹配',42261);if(($callback['app_id']??'')!==(new ConfigService)->getString('payment.alipay_app_id'))throw new BusinessException('支付宝 AppID 不匹配',42262);$o->status=1;$o->gateway_transaction_id=$tradeNo;$o->callback_data=$callback;$o->paid_at=Carbon::now();$o->save();if($o->business_type==='membership')$this->activateMembership($o);elseif($o->business_type==='resource')$this->activateResourcePurchase($o);else $this->creditWallet($o);});
    }
    private function activateResourcePurchase(PaymentOrder $payment): void
    {
        $order = Order::query()->lockForUpdate()->find($payment->business_id);
        if (!$order) throw new BusinessException('资源订单不存在', 40461);
        if ((int)$order->payment_status === 2) return;
        $order->online_paid_amount = $payment->amount;
        $order->payment_status = 2;
        $order->status = 2;
        $order->paid_at = $payment->paid_at ?: Carbon::now();
        $order->completed_at = Carbon::now();
        $order->save();
        $this->grantResourceEntitlements($order);
    }

    private function activateResourceOrder(Order $order): void
    {
        if ((int)$order->payment_status === 2) return;
        $order->payment_status = 2;
        $order->status = 2;
        $order->paid_at = Carbon::now();
        $order->completed_at = Carbon::now();
        $order->save();
        $this->grantResourceEntitlements($order);
    }

    private function grantResourceEntitlements(Order $order): void
    {
        foreach (OrderItem::query()->where('order_id', $order->id)->where('item_type', 'resource')->get() as $item) {
            UserResourceEntitlement::query()->updateOrCreate(
                ['user_id'=>$order->user_id,'resource_id'=>$item->resource_id,'order_item_id'=>$item->id],
                ['resource_version_id'=>$item->resource_version_id,'order_id'=>$order->id,'source_type'=>'purchase',
                 'access_scope'=>'all_versions','status'=>1,'started_at'=>Carbon::now(),'expires_at'=>null,
                 'revoked_at'=>null,'remark'=>'资源购买授权','metadata'=>['order_no'=>$order->order_no]]
            );
        }
    }

    public function refundResourceOrder(int $orderId, string $reason, ?int $operatorId = null): Order
    {
        $order = Order::query()->find($orderId);
        if (!$order || $order->order_type !== 'resource') throw new BusinessException('资源订单不存在', 40450);
        if (!in_array((int)$order->status, [1, 2], true)) throw new BusinessException('仅已支付资源订单可退款', 42267);
        $amount = (float)$order->pay_amount;
        if ((float)$order->online_paid_amount > 0) {
            $payment = PaymentOrder::query()->where('business_type','resource')->where('business_id',$order->id)->where('status',1)->first();
            if (!$payment) throw new BusinessException('未找到已支付的支付宝订单', 40460);
            try {
                $result = $this->alipay()->pay($this->refundPlugins(), ['out_trade_no'=>(string)$payment->order_no,'refund_amount'=>number_format($amount,2,'.',''),'refund_reason'=>$reason,'out_request_no'=>'RR'.$order->order_no]);
                if ((string)$result->get('code') !== '10000') throw new \RuntimeException((string)($result->get('sub_msg') ?: $result->get('msg')));
            } catch (\Throwable $e) { throw new BusinessException('支付宝退款失败：'.$e->getMessage(), 50262); }
        }
        return Db::transaction(function () use ($orderId, $reason, $operatorId, $amount) {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            if ((int)$order->status === 5) return $order;
            if ((float)$order->balance_paid_amount > 0) {
                $wallet = UserWallet::query()->where('user_id',$order->user_id)->lockForUpdate()->firstOrFail();
                $before = (float)$wallet->balance; $wallet->balance = $before + $amount; $wallet->version = (int)$wallet->version + 1; $wallet->save();
                UserWalletLog::query()->create(['user_id'=>$order->user_id,'wallet_id'=>$wallet->id,'transaction_no'=>'RR'.date('ymdHis').random_int(1000,9999),'business_type'=>'resource_refund','business_id'=>(string)$order->id,'change_type'=>1,'amount'=>$amount,'balance_before'=>$before,'balance_after'=>$wallet->balance,'frozen_before'=>$wallet->frozen_balance,'frozen_after'=>$wallet->frozen_balance,'remark'=>'资源退款：'.$reason,'operator_type'=>'admin','operator_id'=>$operatorId]);
            }
            if ((string)$order->currency === 'POINTS') {
                $item = OrderItem::query()->where('order_id', $order->id)->first();
                $points = max(0, (int)($item?->item_snapshot['points_price'] ?? 0));
                if ($points > 0) {
                    $account = UserPointAccount::query()->where('user_id', $order->user_id)->lockForUpdate()->firstOrFail();
                    $before = (int)$account->points;
                    $account->points = $before + $points;
                    $account->total_spent = max(0, (int)$account->total_spent - $points);
                    $account->version = (int)$account->version + 1;
                    $account->save();
                    UserPointLog::query()->create([
                        'user_id'=>$order->user_id,'account_id'=>$account->id,'transaction_no'=>'PR'.date('ymdHis').random_int(1000,9999),
                        'business_type'=>'refund','business_id'=>(string)$order->id,'change_type'=>1,'points'=>$points,
                        'points_before'=>$before,'points_after'=>$account->points,'frozen_before'=>$account->frozen_points,
                        'frozen_after'=>$account->frozen_points,'remark'=>'资源积分退款：'.$reason,
                        'operator_type'=>'admin','operator_id'=>$operatorId,
                    ]);
                }
            }
            UserResourceEntitlement::query()->where('order_id',$order->id)->where('status',1)->update(['status'=>4,'revoked_at'=>Carbon::now(),'remark'=>'退款撤销：'.$reason]);
            $order->status=5; $order->payment_status=4; $order->refunded_amount=$amount; $order->admin_remark=trim(($order->admin_remark?$order->admin_remark.'；':'').'退款：'.$reason); $order->save();
            PaymentOrder::query()->where('business_type','resource')->where('business_id',$order->id)->where('status',1)->update(['status'=>3]);
            return $order;
        });
    }
    private function activateMembership(PaymentOrder $o):void{$d=MembershipOrder::query()->lockForUpdate()->find($o->business_id);if(!$d||$d->pay_status===1)return;$d->pay_status=1;$d->transaction_id=$o->gateway_transaction_id;$d->paid_at=$o->paid_at;$d->save();$m=UserMembership::query()->firstOrNew(['user_id'=>$o->user_id]);$now=Carbon::now();$active=$m->exists&&$m->status===1&&($m->expires_at===null||Carbon::parse($m->expires_at)->gt($now));$m->started_at=$active&&$m->started_at?$m->started_at:$now;$m->expires_at=$d->duration_days===0?null:($active&&$m->expires_at?Carbon::parse($m->expires_at)->addDays($d->duration_days):$now->copy()->addDays($d->duration_days));$m->membership_level_id=$d->membership_level_id;$m->source='purchase';$m->source_id=(string)$d->id;$m->status=1;$m->save();}
    private function creditWallet(PaymentOrder $o):void{$w=UserWallet::query()->where('user_id',$o->user_id)->lockForUpdate()->firstOrFail();$before=(float)$w->balance;$after=$before+(float)$o->amount;$w->balance=$after;$w->total_recharged=(float)$w->total_recharged+(float)$o->amount;$w->version=(int)$w->version+1;$w->save();UserWalletLog::query()->create(['user_id'=>$o->user_id,'wallet_id'=>$w->id,'transaction_no'=>'WL'.date('ymdHis').random_int(1000,9999),'business_type'=>'recharge','business_id'=>(string)$o->id,'change_type'=>1,'amount'=>$o->amount,'balance_before'=>$before,'balance_after'=>$after,'frozen_before'=>$w->frozen_balance,'frozen_after'=>$w->frozen_balance,'remark'=>'支付宝充值','operator_type'=>'system']);}

    public function refundRecharge(int $paymentOrderId, string $reason, ?int $operatorId = null): PaymentOrder
    {
        $reason = trim($reason);
        if ($reason === '') throw new BusinessException('请填写退款原因', 42201);

        $order = Db::transaction(function () use ($paymentOrderId, $reason, $operatorId) {
            $order = PaymentOrder::query()->lockForUpdate()->find($paymentOrderId);
            if (!$order) throw new BusinessException('充值订单不存在', 40460);
            if ($order->business_type !== 'recharge') throw new BusinessException('当前接口仅支持充值订单退款', 42266);
            if ((int)$order->status === 3) return $order;
            if ((int)$order->status !== 1) throw new BusinessException('仅已支付的充值订单可以退款', 42267);

            $wallet = UserWallet::query()->where('user_id', $order->user_id)->lockForUpdate()->first();
            if (!$wallet || (float)$wallet->balance < (float)$order->amount) {
                throw new BusinessException('用户可用余额不足，无法原路退款', 42268);
            }

            $before = (float)$wallet->balance;
            $wallet->balance = $before - (float)$order->amount;
            $wallet->total_refunded = (float)$wallet->total_refunded + (float)$order->amount;
            $wallet->version = (int)$wallet->version + 1;
            $wallet->save();

            UserWalletLog::query()->create([
                'user_id'=>$order->user_id,'wallet_id'=>$wallet->id,
                'transaction_no'=>'RF'.date('ymdHis').random_int(1000,9999),
                'business_type'=>'refund','business_id'=>(string)$order->id,'change_type'=>2,
                'amount'=>$order->amount,'balance_before'=>$before,'balance_after'=>$wallet->balance,
                'frozen_before'=>$wallet->frozen_balance,'frozen_after'=>$wallet->frozen_balance,
                'remark'=>'支付宝充值退款：'.$reason,'operator_type'=>'admin','operator_id'=>$operatorId,
            ]);

            $order->status = 4;
            $data = (array)($order->callback_data ?: []);
            $data['refund'] = ['out_request_no'=>'RF'.$order->order_no, 'reason'=>$reason, 'operator_id'=>$operatorId, 'requested_at'=>date('Y-m-d H:i:s')];
            $order->callback_data = $data;
            $order->save();
            return $order;
        });

        if ((int)$order->status === 3) return $order;

        try {
            $result = $this->alipay()->pay($this->refundPlugins(), [
                'out_trade_no'=>(string)$order->order_no,
                'refund_amount'=>number_format((float)$order->amount, 2, '.', ''),
                'refund_reason'=>$reason,
                'out_request_no'=>'RF'.$order->order_no,
            ]);
            if ((string)$result->get('code') !== '10000') {
                throw new \RuntimeException((string)($result->get('sub_msg') ?: $result->get('msg') ?: '支付宝退款失败'));
            }
        } catch (\Throwable $e) {
            Db::transaction(function () use ($paymentOrderId) {
                $order = PaymentOrder::query()->lockForUpdate()->find($paymentOrderId);
                if (!$order || (int)$order->status !== 4) return;
                $wallet = UserWallet::query()->where('user_id', $order->user_id)->lockForUpdate()->first();
                if ($wallet) {
                    $wallet->balance = (float)$wallet->balance + (float)$order->amount;
                    $wallet->total_refunded = max(0, (float)$wallet->total_refunded - (float)$order->amount);
                    $wallet->version = (int)$wallet->version + 1;
                    $wallet->save();
                }
                UserWalletLog::query()->where('business_type','refund')->where('business_id',(string)$order->id)->latest('id')->limit(1)->delete();
                $order->status = 1;
                $order->save();
            });
            Log::error('payment.alipay.refund_failed', ['order_id'=>$paymentOrderId,'message'=>$e->getMessage()]);
            throw new BusinessException('支付宝退款失败：'.$e->getMessage(), 50262);
        }

        return Db::transaction(function () use ($paymentOrderId, $result) {
            $order = PaymentOrder::query()->lockForUpdate()->findOrFail($paymentOrderId);
            $data = (array)($order->callback_data ?: []);
            $data['refund']['gateway_response'] = $result->all();
            $data['refund']['refunded_at'] = date('Y-m-d H:i:s');
            $order->callback_data = $data;
            $order->status = 3;
            $order->save();
            return $order;
        });
    }
    private function assertEnabled():void{$c=new ConfigService;$c->refresh();if(!$c->getBool('payment.enabled')||!$c->getBool('payment.alipay_enabled'))throw new BusinessException('支付宝支付暂未启用',42260);}
    private function alipay()
    {
        Pay::clear();
        $c = new ConfigService();
        $private = $this->privateKey($c->getString('payment.alipay_private_key'));
        $public = $this->publicKey($c->getString('payment.alipay_public_key'));
        $config = ['_force'=>true,'alipay'=>['default'=>[
            'app_id'=>$c->getString('payment.alipay_app_id'),
            'app_secret_cert'=>$private,
            'alipay_public_cert_path'=>$public,
            'app_public_cert_sn'=>'normal-key-mode',
            'alipay_root_cert_sn'=>'normal-key-mode',
            'return_url'=>$c->getString('payment.alipay_return_url'),
            'notify_url'=>$c->getString('payment.alipay_notify_url'),
            'mode'=>Pay::MODE_NORMAL,
        ]]];
        Pay::config($config);
        return Pay::alipay();
    }

    private function publicKey(string $value): string
    {
        $key = $this->keyMaterial($value);
        if (!str_contains($key, '-----BEGIN')) {
            $body = preg_replace('/\s+/', '', $key);
            $candidates = [
                "-----BEGIN PUBLIC KEY-----\n".wordwrap($body, 64, "\n", true)."\n-----END PUBLIC KEY-----",
                "-----BEGIN CERTIFICATE-----\n".wordwrap($body, 64, "\n", true)."\n-----END CERTIFICATE-----",
            ];
            foreach ($candidates as $candidate) {
                if (openssl_pkey_get_public($candidate) !== false) { $key = $candidate; break; }
            }
        }
        if (openssl_pkey_get_public($key) === false) {
            throw new BusinessException('支付宝公钥格式无效，请填写支付宝开放平台提供的支付宝公钥', 42263);
        }
        return $key;
    }

    private function privateKey(string $value): string
    {
        $key = $this->keyMaterial($value);
        $body = preg_replace('/-----BEGIN (?:RSA )?PRIVATE KEY-----|-----END (?:RSA )?PRIVATE KEY-----|\s+/', '', $key);
        foreach (['PRIVATE KEY', 'RSA PRIVATE KEY'] as $type) {
            $pem = "-----BEGIN {$type}-----\n".wordwrap($body, 64, "\n", true)."\n-----END {$type}-----";
            if (openssl_pkey_get_private($pem) !== false) return $body;
        }
        throw new BusinessException('支付宝应用私钥格式无效', 42264);
    }

    private function keyMaterial(string $value): string
    {
        $value = trim($value);
        if ($value === '') throw new BusinessException('支付宝密钥配置不完整', 42265);
        if (is_file($value)) {
            $contents = file_get_contents($value);
            if ($contents === false) throw new BusinessException('支付宝密钥文件无法读取', 42265);
            return trim($contents);
        }
        return str_replace(["\r\n", "\r"], "\n", $value);
    }

    private function scanPlugins(): array
    {
        return [StartPlugin::class,AlipayPublicKeyModePlugin::class,\Yansongda\Pay\Plugin\Alipay\V2\Pay\Scan\PayPlugin::class,FormatPayloadBizContentPlugin::class,AddPayloadSignaturePlugin::class,AddRadarPlugin::class,VerifySignaturePlugin::class,ResponsePlugin::class,ParserPlugin::class];
    }

    private function h5Plugins(): array
    {
        return [StartPlugin::class,AlipayPublicKeyModePlugin::class,\Yansongda\Pay\Plugin\Alipay\V2\Pay\H5\PayPlugin::class,FormatPayloadBizContentPlugin::class,AddPayloadSignaturePlugin::class,AddRadarPlugin::class,ResponseHtmlPlugin::class,ParserPlugin::class];
    }

    private function refundPlugins(): array
    {
        return [StartPlugin::class,AlipayPublicKeyModePlugin::class,\Yansongda\Pay\Plugin\Alipay\V2\Pay\Web\RefundPlugin::class,FormatPayloadBizContentPlugin::class,AddPayloadSignaturePlugin::class,AddRadarPlugin::class,VerifySignaturePlugin::class,ResponsePlugin::class,ParserPlugin::class];
    }

    private function closePlugins(): array
    {
        return [StartPlugin::class,AlipayPublicKeyModePlugin::class,\Yansongda\Pay\Plugin\Alipay\V2\Pay\Scan\ClosePlugin::class,FormatPayloadBizContentPlugin::class,AddPayloadSignaturePlugin::class,AddRadarPlugin::class,VerifySignaturePlugin::class,ResponsePlugin::class,ParserPlugin::class];
    }
}

<?php
namespace app\api\membership\service;
use Carbon\Carbon;
use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\MembershipLevel;
use app\common\model\MembershipOrder;
use app\common\model\User;
use app\common\model\UserMembership;
use app\common\model\UserWallet;
use app\common\model\UserWalletLog;
use support\Db;
class MembershipService extends BasicService
{
    public function levels(): array
    {
        return MembershipLevel::query()->with('iconFile:id,url')->where('status', 1)->orderBy('sort')->orderBy('id')
            ->get()->map(fn ($level) => $this->formatLevel($level))->all();
    }
    public function purchase(int $userId, int $levelId): array
    {
        $result = Db::transaction(function () use ($userId, $levelId) {
            $level = MembershipLevel::query()->where('status', 1)->find($levelId);
            if (!$level) throw new BusinessException('会员档位不存在或已停用', 40440);
            $wallet = UserWallet::query()->where('user_id', $userId)->lockForUpdate()->first();
            $price = round((float)$level->price, 2); $balance = (float)($wallet?->balance ?? 0);
            if (!$wallet || (int)$wallet->status !== 1) throw new BusinessException('账户钱包不可用', 42251);
            if ($balance < $price) throw new BusinessException('账户余额不足，请先充值', 42252);
            $now = Carbon::now();
            $order = MembershipOrder::query()->create([
                'order_no' => 'VIP'.date('ymdHis').random_int(1000,9999), 'user_id' => $userId,
                'membership_level_id' => $levelId, 'membership_name' => (string)$level->name,
                'duration_days' => (int)$level->duration_days, 'original_amount' => $level->original_price ?: $price,
                'discount_amount' => 0, 'pay_amount' => $price, 'pay_type' => 'balance', 'pay_status' => 1,
                'paid_at' => $now, 'remark' => '用户前台余额开通会员',
            ]);
            $after = round($balance-$price, 2); $wallet->balance = $after;
            $wallet->total_consumed = (float)$wallet->total_consumed+$price; $wallet->version = (int)$wallet->version+1; $wallet->save();
            UserWalletLog::query()->create([
                'user_id'=>$userId,'wallet_id'=>(int)$wallet->id,'transaction_no'=>'WL'.date('ymdHis').random_int(1000,9999),
                'business_type'=>'membership','business_id'=>(string)$order->id,'change_type'=>2,'amount'=>$price,
                'balance_before'=>$balance,'balance_after'=>$after,'frozen_before'=>(float)$wallet->frozen_balance,
                'frozen_after'=>(float)$wallet->frozen_balance,'remark'=>'开通'.$level->name,'operator_type'=>'user','operator_id'=>$userId,
            ]);
            $membership = UserMembership::query()->firstOrNew(['user_id'=>$userId]);
            $active = $membership->exists && (int)$membership->status===1 && ($membership->expires_at===null || Carbon::parse($membership->expires_at)->gt($now));
            $membership->started_at = $active && $membership->started_at ? $membership->started_at : $now;
            $days=(int)$level->duration_days;
            $membership->expires_at=$days===0?null:($active&&$membership->expires_at?Carbon::parse($membership->expires_at)->addDays($days):$now->copy()->addDays($days));
            $membership->membership_level_id=$levelId; $membership->source='purchase'; $membership->source_id=(string)$order->id;
            $membership->status=1; $membership->auto_renew=0; $membership->save();
            return ['order'=>$order,'balance'=>$after];
        });
        $user=User::query()->findOrFail($userId);
        return ['order_no'=>(string)$result['order']->order_no,'balance'=>$result['balance'],'user'=>ApiPresenter::formatUser($user)];
    }
    protected function formatLevel(MembershipLevel $level): array
    {
        return ['id'=>(int)$level->id,'code'=>(string)$level->code,'name'=>(string)$level->name,
            'icon_url'=>(string)($level->iconFile?->url??''),'color'=>(string)($level->color?:'#f59e0b'),
            'price'=>(float)$level->price,'original_price'=>(float)$level->original_price,'duration_days'=>(int)$level->duration_days,
            'discount_rate'=>(float)$level->discount_rate,'daily_points'=>(int)$level->daily_points,
            'daily_download_limit'=>(int)$level->daily_download_limit,'benefits'=>$level->benefits?:[],
            'description'=>(string)($level->description??'')];
    }
}

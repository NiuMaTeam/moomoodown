<?php

namespace app\api\payment\service;

use app\common\BasicService;
use app\common\model\MembershipOrder;
use app\common\model\Order;
use app\common\model\PaymentOrder;
use app\common\model\UserMembership;
use Carbon\Carbon;
use support\Db;
use support\Log;

class OrderLifecycleService extends BasicService
{
    /** @return array{memberships:int,payments:int} */
    public function sweep(int $limit = 100): array
    {
        $now = Carbon::now();
        $memberships = UserMembership::query()
            ->where('status', 1)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->update(['status' => 2, 'updated_at' => $now]);

        $ids = PaymentOrder::query()
            ->where('status', 0)
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', $now)
            ->orderBy('id')
            ->limit(max(1, min(500, $limit)))
            ->pluck('id')
            ->map(fn ($id) => (int)$id)
            ->all();

        $closed = 0;
        $paymentService = new PaymentService();
        foreach ($ids as $id) {
            try {
                if ($paymentService->closeExpiredPaymentOrder($id)) $closed++;
            } catch (\Throwable $e) {
                Log::warning('payment.lifecycle.close_failed', ['payment_order_id'=>$id, 'message'=>$e->getMessage()]);
            }
        }

        return ['memberships'=>(int)$memberships, 'payments'=>$closed];
    }

    public static function closeLocal(PaymentOrder $payment): void
    {
        $now = Carbon::now();
        $data = (array)($payment->callback_data ?: []);
        $data['lifecycle'] = ['closed_by'=>'timeout', 'closed_at'=>$now->format('Y-m-d H:i:s')];
        $payment->status = 2;
        $payment->callback_data = $data;
        $payment->save();

        if ($payment->business_type === 'membership' && $payment->business_id) {
            MembershipOrder::query()->where('id', $payment->business_id)->where('pay_status', 0)
                ->update(['pay_status'=>3, 'closed_at'=>$now, 'updated_at'=>$now]);
        } elseif ($payment->business_type === 'resource' && $payment->business_id) {
            Order::query()->where('id', $payment->business_id)->where('status', 0)
                ->update(['status'=>3, 'payment_status'=>3, 'closed_at'=>$now, 'updated_at'=>$now]);
        }
    }
}

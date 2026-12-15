<?php

namespace app\payment\process;

use app\api\payment\service\OrderLifecycleService;
use app\common\process\RegistersAsCustomProcess;
use support\Log;
use Workerman\Timer;

class OrderLifecycleProcess implements RegistersAsCustomProcess
{
    public static function processName(): string
    {
        return 'payment-order-lifecycle';
    }

    public static function processConfig(): array
    {
        return ['count'=>1, 'reloadable'=>true];
    }

    public function onWorkerStart(): void
    {
        $run = function (): void {
            try {
                $result = (new OrderLifecycleService())->sweep();
                if ($result['memberships'] || $result['payments']) {
                    Log::info('payment.lifecycle.sweep', $result);
                }
            } catch (\Throwable $e) {
                Log::error('payment.lifecycle.sweep_failed', ['message'=>$e->getMessage()]);
            }
        };

        Timer::add(60, $run);
        Timer::add(3, $run, [], false);
    }
}

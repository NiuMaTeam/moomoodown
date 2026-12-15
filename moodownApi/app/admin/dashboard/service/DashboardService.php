<?php

namespace app\admin\dashboard\service;

use app\common\BasicService;
use app\common\model\Comment;
use app\common\model\MembershipOrder;
use app\common\model\Order;
use app\common\model\Resource;
use app\common\model\ResourceDownloadLog;
use app\common\model\User;
use Carbon\Carbon;
use support\Db;

class DashboardService extends BasicService
{
    public function summary(): array
    {
        $todayStart = Carbon::today()->toDateTimeString();
        $monthStart = Carbon::now()->startOfMonth()->toDateTimeString();

        $resourceTotal = (int)Resource::query()->count();
        $resourceToday = (int)Resource::query()->where('created_at', '>=', $todayStart)->count();
        $pendingResources = (int)Resource::query()->where('status', 1)->count();

        $userTotal = (int)User::query()->count();
        $userToday = (int)User::query()->where('created_at', '>=', $todayStart)->count();

        $ordersToday = (int)Order::query()
            ->whereIn('status', [1, 2])
            ->where('paid_at', '>=', $todayStart)
            ->count();
        $ordersTodayAmount = (float)Order::query()
            ->whereIn('status', [1, 2])
            ->where('paid_at', '>=', $todayStart)
            ->sum('pay_amount');

        $membershipToday = (int)MembershipOrder::query()
            ->where('pay_status', 1)
            ->where('paid_at', '>=', $todayStart)
            ->count();

        $monthRevenue = (float)Order::query()
            ->whereIn('status', [1, 2])
            ->where('paid_at', '>=', $monthStart)
            ->sum('pay_amount');
        $monthMembershipRevenue = (float)MembershipOrder::query()
            ->where('pay_status', 1)
            ->where('pay_type', '<>', 'manual')
            ->where('paid_at', '>=', $monthStart)
            ->sum('pay_amount');

        $pendingComments = (int)Comment::query()->where('status', 0)->count();
        $refundingOrders = (int)Order::query()->where('status', 4)->count();

        return [
            'metrics' => [
                [
                    'key' => 'resources',
                    'label' => '资源总数',
                    'value' => $resourceTotal,
                    'hint' => '今日新增 ' . $resourceToday . ' 项',
                    'change' => null,
                ],
                [
                    'key' => 'orders_today',
                    'label' => '今日订单',
                    'value' => $ordersToday + $membershipToday,
                    'hint' => '成交金额 ¥' . number_format($ordersTodayAmount, 2, '.', ''),
                    'change' => null,
                ],
                [
                    'key' => 'users',
                    'label' => '注册用户',
                    'value' => $userTotal,
                    'hint' => '今日新增 ' . $userToday . ' 人',
                    'change' => null,
                ],
                [
                    'key' => 'revenue_month',
                    'label' => '本月收入',
                    'value' => round($monthRevenue + $monthMembershipRevenue, 2),
                    'hint' => '含资源与会员付费',
                    'change' => null,
                ],
            ],
            'todos' => [
                ['key' => 'pending_resources', 'title' => '待审核资源', 'value' => $pendingResources, 'path' => '/resources/review', 'color' => 'warning'],
                ['key' => 'pending_comments', 'title' => '待审核评论', 'value' => $pendingComments, 'path' => '/comments', 'color' => 'info'],
                ['key' => 'refunding_orders', 'title' => '退款中订单', 'value' => $refundingOrders, 'path' => '/orders', 'color' => 'error'],
            ],
            'updated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    /**
     * @return array{range:string,days:list<array>,totals:array}
     */
    public function trends(string $range = '30d'): array
    {
        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            'year' => max(1, (int)Carbon::now()->dayOfYear),
            default => 30,
        };

        $start = Carbon::today()->subDays($days - 1)->startOfDay();
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $labels[] = $start->copy()->addDays($i)->format('Y-m-d');
        }

        $orderRows = Order::query()
            ->whereIn('status', [1, 2])
            ->where('paid_at', '>=', $start->toDateTimeString())
            ->selectRaw('DATE(paid_at) as d, COUNT(*) as cnt, SUM(pay_amount) as amount')
            ->groupBy(Db::raw('DATE(paid_at)'))
            ->get()
            ->keyBy('d');

        $membershipRows = MembershipOrder::query()
            ->where('pay_status', 1)
            ->where(function ($q) {
                $q->whereNull('pay_type')->orWhere('pay_type', '<>', 'manual');
            })
            ->where('paid_at', '>=', $start->toDateTimeString())
            ->selectRaw('DATE(paid_at) as d, COUNT(*) as cnt, SUM(pay_amount) as amount')
            ->groupBy(Db::raw('DATE(paid_at)'))
            ->get()
            ->keyBy('d');

        $userRows = User::query()
            ->where('created_at', '>=', $start->toDateTimeString())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt')
            ->groupBy(Db::raw('DATE(created_at)'))
            ->get()
            ->keyBy('d');

        $downloadRows = ResourceDownloadLog::query()
            ->where('created_at', '>=', $start->toDateTimeString())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt')
            ->groupBy(Db::raw('DATE(created_at)'))
            ->get()
            ->keyBy('d');

        $series = [];
        $totalOrders = 0;
        $totalRevenue = 0.0;
        $totalUsers = 0;
        $totalDownloads = 0;

        foreach ($labels as $day) {
            $oCnt = (int)($orderRows[$day]->cnt ?? 0) + (int)($membershipRows[$day]->cnt ?? 0);
            $oAmt = (float)($orderRows[$day]->amount ?? 0) + (float)($membershipRows[$day]->amount ?? 0);
            $uCnt = (int)($userRows[$day]->cnt ?? 0);
            $dCnt = (int)($downloadRows[$day]->cnt ?? 0);

            $totalOrders += $oCnt;
            $totalRevenue += $oAmt;
            $totalUsers += $uCnt;
            $totalDownloads += $dCnt;

            $series[] = [
                'date' => $day,
                'orders' => $oCnt,
                'revenue' => round($oAmt, 2),
                'users' => $uCnt,
                'downloads' => $dCnt,
            ];
        }

        return [
            'range' => $range,
            'days' => $series,
            'totals' => [
                'orders' => $totalOrders,
                'revenue' => round($totalRevenue, 2),
                'users' => $totalUsers,
                'downloads' => $totalDownloads,
            ],
            'updated_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}

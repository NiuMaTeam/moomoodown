<?php

namespace app\admin\testData\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Category;
use app\common\model\Order;
use app\common\model\Resource;
use app\common\model\User;
use database\seeders\ResourceCommerceTestSeeder;
use support\Db;

class TestDataService extends BasicService
{
    private function resourceQuery()
    {
        return Resource::query()->withTrashed()->where(function ($query) {
            $query->where('extra_data->test_fixture', true)
                ->orWhere('resource_no', 'like', 'TEST-%')
                ->orWhere('resource_no', 'like', 'DEMO-FULLTEXT-%')
                ->orWhere('resource_no', 'like', 'GALLERY-DEMO-%');
        });
    }

    private function userQuery()
    {
        return User::query()->withTrashed()->where('register_source', 'test_fixture');
    }

    public function summary(): array
    {
        $resourceIds = $this->resourceQuery()->pluck('id')->map(fn ($id)=>(int)$id)->all();
        $userIds = $this->userQuery()->pluck('id')->map(fn ($id)=>(int)$id)->all();
        $orderIds = $this->testOrderIds($resourceIds, $userIds);
        return [
            'resources'=>(int)count($resourceIds),
            'users'=>(int)count($userIds),
            'orders'=>(int)count($orderIds),
            'resource_items'=>$this->resourceQuery()->orderBy('id')->get(['id','title','resource_no','status'])
                ->map(fn ($row)=>['id'=>(int)$row->id,'title'=>(string)$row->title,'resource_no'=>(string)$row->resource_no,'status'=>(int)$row->status])->all(),
            'safe_rule'=>'仅清理 extra_data.test_fixture=true、TEST-/DEMO-FULLTEXT-/GALLERY-DEMO- 编号资源，以及 register_source=test_fixture 的账号和关联交易数据',
        ];
    }

    public function generate(string $confirmation): array
    {
        if ($confirmation !== '生成测试数据') throw new BusinessException('确认文本不正确', 42201);
        $generated = (new ResourceCommerceTestSeeder())->run();
        return ['generated'=>$generated,'summary'=>$this->summary()];
    }

    public function cleanup(string $confirmation): array
    {
        if ($confirmation !== '清理测试数据') throw new BusinessException('确认文本不正确', 42201);
        $resourceIds = $this->resourceQuery()->pluck('id')->map(fn ($id)=>(int)$id)->all();
        $userIds = $this->userQuery()->pluck('id')->map(fn ($id)=>(int)$id)->all();
        $orderIds = $this->testOrderIds($resourceIds, $userIds);
        $before = ['resources'=>count($resourceIds),'users'=>count($userIds),'orders'=>count($orderIds)];

        Db::transaction(function () use ($resourceIds, $userIds, $orderIds) {
            if ($orderIds) {
                Db::table('payment_records')->whereIn('order_id', $orderIds)->delete();
                Db::table('refund_records')->whereIn('order_id', $orderIds)->delete();
                Db::table('payment_orders')->where('business_type','resource')->whereIn('business_id', $orderIds)->delete();
                Order::query()->whereIn('id', $orderIds)->forceDelete();
            }
            if ($userIds) {
                Db::table('payment_records')->whereIn('user_id', $userIds)->delete();
                Db::table('refund_records')->whereIn('user_id', $userIds)->delete();
                Db::table('payment_orders')->whereIn('user_id', $userIds)->delete();
                Db::table('membership_orders')->whereIn('user_id', $userIds)->delete();
                Db::table('user_growth_logs')->whereIn('user_id', $userIds)->delete();
                Db::table('user_point_logs')->whereIn('user_id', $userIds)->delete();
                Db::table('user_wallet_logs')->whereIn('user_id', $userIds)->delete();
            }
            if ($resourceIds) Resource::query()->withTrashed()->whereIn('id', $resourceIds)->forceDelete();
            if ($userIds) User::query()->withTrashed()->whereIn('id', $userIds)->forceDelete();
            Category::query()->get()->each(function (Category $category) {
                $category->resource_count = Resource::query()->where('primary_category_id',$category->id)->where('status',2)->count();
                $category->save();
            });
        });
        return ['removed'=>$before,'summary'=>$this->summary()];
    }

    /** @return list<int> */
    private function testOrderIds(array $resourceIds, array $userIds): array
    {
        if (!$resourceIds && !$userIds) return [];
        $ids = Order::query()->where(function ($query) use ($resourceIds, $userIds) {
            if ($userIds) {
                $query->whereIn('user_id', $userIds);
                if ($resourceIds) $query->orWhereHas('orderItems', fn ($items)=>$items->whereIn('resource_id',$resourceIds));
            } elseif ($resourceIds) {
                $query->whereHas('orderItems', fn ($items)=>$items->whereIn('resource_id',$resourceIds));
            }
        })->pluck('id')->map(fn ($id)=>(int)$id)->all();
        return array_values(array_unique($ids));
    }
}

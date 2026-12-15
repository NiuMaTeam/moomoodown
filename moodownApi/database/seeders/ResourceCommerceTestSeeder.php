<?php

namespace database\seeders;

use app\common\model\AdminUser;
use app\common\model\Category;
use app\common\model\MembershipLevel;
use app\common\model\Resource;
use app\common\model\ResourceContent;
use app\common\model\ResourceDownloadLink;
use app\common\model\ResourceMembershipRule;
use app\common\model\User;
use app\common\model\UserMembership;
use app\common\model\UserWallet;
use support\Db;

class ResourceCommerceTestSeeder
{
    /** @return array<string,mixed> */
    public function run(): array
    {
        return Db::transaction(function () {
            $category = Category::query()->where('status', 1)->orderBy('id')->first();
            if (!$category) throw new \RuntimeException('No enabled category exists.');
            $adminId = AdminUser::query()->where('status', 1)->value('id');
            $level = MembershipLevel::query()->where('status', 1)->orderBy('sort')->orderBy('id')->first();
            $password = 'MoodownTest2026!';
            $accounts = [];
            foreach ([['commerce_test_free','商业测试-普通用户',false],['commerce_test_member','商业测试-会员用户',true]] as [$username,$nickname,$member]) {
                $user = User::query()->withTrashed()->where('username',$username)->first() ?: new User();
                if ($user->trashed()) $user->restore();
                $user->fill(['username'=>$username,'nickname'=>$nickname,'email'=>$username.'@example.test','password_hash'=>password_hash($password,PASSWORD_BCRYPT),'email_verified_at'=>date('Y-m-d H:i:s'),'status'=>1,'register_source'=>'test_fixture','register_ip'=>'127.0.0.1','password_changed_at'=>date('Y-m-d H:i:s')])->save();
                UserWallet::query()->updateOrCreate(['user_id'=>$user->id],['balance'=>100,'frozen_balance'=>0,'status'=>1,'version'=>0]);
                UserMembership::query()->where('user_id',$user->id)->delete();
                if ($member && $level) UserMembership::query()->create(['user_id'=>$user->id,'membership_level_id'=>$level->id,'source'=>'test','source_id'=>'commerce-fixture','started_at'=>date('Y-m-d H:i:s'),'expires_at'=>date('Y-m-d H:i:s',strtotime('+30 days')),'status'=>1,'auto_renew'=>0]);
                $accounts[]=['username'=>$username,'password'=>$password,'member'=>$member,'balance'=>100];
            }
            $cases = [
                ['slug'=>'test-free-download','title'=>'TEST-免费+下载','access_type'=>'free','price'=>0,'allow_download'=>1],
                ['slug'=>'test-paid-discount-download','title'=>'TEST-付费+会员8折+下载','access_type'=>'paid','price'=>10,'allow_download'=>1,'discount'=>80],
                ['slug'=>'test-member-download','title'=>'TEST-会员专属+下载','access_type'=>'member','price'=>0,'allow_download'=>1],
                ['slug'=>'test-paid-hidden-content','title'=>'TEST-付费+查看隐藏内容','access_type'=>'paid','price'=>2,'allow_download'=>0,'hidden'=>true],
            ];
            $result = [];
            foreach ($cases as $index => $case) {
                $resource = Resource::query()->withTrashed()->where('slug', $case['slug'])->first() ?: new Resource();
                if ($resource->trashed()) $resource->restore();
                $resource->fill([
                    'resource_no'=>'TEST-COMMERCE-'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT),
                    'user_id'=>null,'admin_id'=>$adminId,'primary_category_id'=>$category->id,'content_type'=>'marketplace',
                    'title'=>$case['title'],'subtitle'=>'资源权限自动化验收数据','slug'=>$case['slug'],
                    'summary'=>'仅用于测试购买、会员、折扣、隐藏内容和下载授权。',
                    'access_type'=>$case['access_type'],'price'=>$case['price'],'points_price'=>0,
                    'allow_comment'=>0,'allow_download'=>$case['allow_download'],'allow_preview'=>1,
                    'is_featured'=>0,'is_top'=>0,'is_original'=>1,'status'=>2,'sort'=>9000+$index,
                    'published_at'=>date('Y-m-d H:i:s'),'last_updated_at'=>date('Y-m-d H:i:s'),
                    'version_name'=>'TEST-1.0','language'=>'zh-CN','platform'=>'all','extra_data'=>['test_fixture'=>true,'test_case'=>$case['slug']],
                ])->save();
                ResourceContent::query()->updateOrCreate(['resource_id'=>$resource->id],[
                    'introduction'=>'这是可重复创建的商业权限测试资源。','content'=>'<p>公开内容：未购买用户可以看到这一段。</p>',
                    'editor_type'=>'html','purchase_notice'=>'TEST 数据，请使用测试金额。',
                    'content_blocks'=>!empty($case['hidden']) ? [['id'=>'test-secret-1','type'=>'hidden','title'=>'TEST 付费隐藏内容','access_type'=>'purchase','content'=>'<p><strong>TEST-SECRET-OK</strong>：只有服务端确认已购买后才会返回这段文字。</p>']] : [],
                ]);
                ResourceDownloadLink::query()->where('resource_id',$resource->id)->forceDelete();
                if ($case['allow_download']) ResourceDownloadLink::query()->create(['resource_id'=>$resource->id,'version_id'=>null,'provider'=>'custom','name'=>'TEST 下载链接','url'=>'https://example.com/moodown-test/'.$case['slug'].'.zip','access_code'=>'test','decompression_password'=>'moodown','sort'=>0,'status'=>1,'download_count'=>0]);
                ResourceMembershipRule::query()->where('resource_id',$resource->id)->delete();
                if (!empty($case['discount']) && $level) ResourceMembershipRule::query()->create(['resource_id'=>$resource->id,'membership_level_id'=>$level->id,'access_type'=>'discount','discount_rate'=>$case['discount'],'fixed_price'=>null,'can_view'=>1,'can_preview'=>1,'can_download'=>1,'download_limit'=>0,'status'=>1,'priority'=>100]);
                $result[]=['id'=>(int)$resource->id,'slug'=>$resource->slug,'title'=>$resource->title,'membership_level'=>$level?->name,'expected_member_price'=>!empty($case['discount'])?8.00:null];
            }
            return ['accounts'=>$accounts,'resources'=>$result];
        });
    }
}

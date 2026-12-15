<?php

namespace app\admin\system\logic;

use app\common\model\Config;
use app\common\model\ConfigGroup;
use app\common\exception\BusinessException;
use app\common\service\ConfigService;

class ConfigLogic
{
    /**
     * 分组显示标签和图标的默认映射（仅用于 UI 展示）
     */
    private const GROUP_META = [
        'site'     => ['label' => '站点设置', 'icon' => 'mdi-cog-outline'],
        'mail'     => ['label' => '邮件服务', 'icon' => 'mdi-email-outline'],
        'security' => ['label' => '安全策略', 'icon' => 'mdi-shield-lock-outline'],
        'upload'   => ['label' => '上传存储', 'icon' => 'mdi-cloud-upload-outline'],
        'payment'  => ['label' => '支付配置', 'icon' => 'mdi-credit-card-outline'],
        'withdraw' => ['label' => '提现配置', 'icon' => 'mdi-cash-fast'],
        'resource' => ['label' => '资源设置', 'icon' => 'mdi-folder-open-outline'],
        'user'     => ['label' => '用户设置', 'icon' => 'mdi-account-group-outline'],
        'theme'    => ['label' => '主题外观', 'icon' => 'mdi-palette-outline'],
        'sign_in'  => ['label' => '积分签到', 'icon' => 'mdi-calendar-check-outline'],
    ];

    /**
     * 已有独立业务页的配置分组，不在「系统设置」侧栏展示，避免双入口。
     * 数据仍存 mo_config，专用页通过 GET/PUT /settings/{group} 读写。
     */
    private const HIDDEN_FROM_SETTINGS_UI = [
        'sign_in',   // 会员管理 → 积分签到规则
        'baidu_pan', // Token 由 OAuth 自动维护，不在设置项列表暴露
        'payment',   // 敏感支付参数仅允许在独立支付配置页维护
    ];

    /**
     * 从数据库动态获取分组列表
     */
    public function groups(): array
    {
        $this->ensurePaymentConfigs();
        $counts = Config::query()->selectRaw('`group`, COUNT(*) count')->groupBy('group')->get()->keyBy('group');
        return ConfigGroup::query()
            ->whereNotIn('code', self::HIDDEN_FROM_SETTINGS_UI)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'code' => $g->code,
                'label' => $g->name,
                'name' => $g->name,
                'icon' => $g->icon,
                'description' => $g->description,
                'status' => (int)$g->status,
                'sort' => (int)$g->sort,
                'count' => (int)($counts->get($g->code)?->count ?? 0),
            ])
            ->toArray();
    }

    public function createGroup(array $data): array { $this->assertCode($data['code']); if(ConfigGroup::query()->where('code',$data['code'])->exists()) throw new BusinessException('分组编码已存在',42251); return $this->groupArray(ConfigGroup::query()->create($this->normalizeGroup($data))); }
    public function updateGroup(int $id,array $data): array { $g=ConfigGroup::query()->find($id); if(!$g) throw new BusinessException('配置分组不存在',40451); if(isset($data['code'])){$this->assertCode($data['code']); if(ConfigGroup::query()->where('code',$data['code'])->where('id','<>',$id)->exists()) throw new BusinessException('分组编码已存在',42251); if($data['code']!==$g->code){ Config::query()->where('group',$g->code)->update(['group'=>$data['code']]); }} $g->fill($this->normalizeGroup($data))->save(); return $this->groupArray($g->fresh()); }
    public function deleteGroup(int $id): void { $g=ConfigGroup::query()->find($id); if(!$g) throw new BusinessException('配置分组不存在',40451); if(Config::query()->where('group',$g->code)->exists()) throw new BusinessException('请先删除或迁移该分组下的配置项',42252); $g->delete(); }
    public function items(array $p): array { $page=(int)($p['page']??1);$size=(int)($p['page_size']??20);$q=Config::query();if(!empty($p['group']))$q->where('group',$p['group']);if(!empty($p['keyword'])){$k='%'.$p['keyword'].'%';$q->where(fn($x)=>$x->where('key','like',$k)->orWhere('name','like',$k));}if(isset($p['status'])&&$p['status']!=='')$q->where('status',(int)$p['status']);$total=(clone $q)->count();$rows=$q->orderBy('sort')->orderBy('id')->forPage($page,$size)->get()->map(fn($x)=>$this->itemArray($x))->toArray();return ['items'=>$rows,'total'=>$total,'page'=>$page,'page_size'=>$size]; }
    public function createItem(array $d): array { $this->assertGroup($d['group']);$this->assertKey($d['key']);if(Config::query()->where('key',$d['key'])->exists())throw new BusinessException('配置 Key 已存在',42253);return $this->itemArray(Config::query()->create($this->normalizeItem($d))); }
    public function updateItem(int $id,array $d): array { $x=Config::query()->find($id);if(!$x)throw new BusinessException('配置项不存在',40452);if(isset($d['group']))$this->assertGroup($d['group']);if(isset($d['key'])){$this->assertKey($d['key']);if(Config::query()->where('key',$d['key'])->where('id','<>',$id)->exists())throw new BusinessException('配置 Key 已存在',42253);} $x->fill($this->normalizeItem($d))->save();return $this->itemArray($x->fresh()); }
    public function deleteItem(int $id): void { $x=Config::query()->find($id);if(!$x)throw new BusinessException('配置项不存在',40452);$x->delete(); }
    private function assertCode(string $v):void{if(!preg_match('/^[a-z][a-z0-9_]*$/',$v))throw new BusinessException('分组编码只能使用小写字母、数字和下划线',42254);}
    private function assertKey(string $v):void{if(!preg_match('/^[a-z][a-z0-9_.]*$/',$v))throw new BusinessException('配置 Key 格式不正确',42255);}
    private function assertGroup(string $v):void{if(!ConfigGroup::query()->where('code',$v)->exists())throw new BusinessException('配置分组不存在',42256);}
    private function normalizeGroup(array $d):array{return array_filter(['code'=>$d['code']??null,'name'=>$d['name']??null,'icon'=>$d['icon']??null,'description'=>$d['description']??null,'status'=>isset($d['status'])?(int)$d['status']:null,'sort'=>isset($d['sort'])?(int)$d['sort']:null],fn($v)=>$v!==null);}
    private function normalizeItem(array $d):array{if(array_key_exists('value',$d)&&in_array($d['type']??'', ['json','array'],true)&&!is_string($d['value']))$d['value']=json_encode($d['value'],JSON_UNESCAPED_UNICODE);return array_filter($d,fn($v)=>$v!==null);}
    private function groupArray($g):array{return ['id'=>$g->id,'code'=>$g->code,'label'=>$g->name,'name'=>$g->name,'icon'=>$g->icon,'description'=>$g->description,'status'=>(int)$g->status,'sort'=>(int)$g->sort,'count'=>Config::query()->where('group',$g->code)->count()];}
    private function itemArray($x):array{return ['id'=>$x->id,'group'=>$x->group,'key'=>$x->key,'value'=>$this->castValue($x->value,$x->type),'type'=>$x->type,'name'=>$x->name,'description'=>$x->description,'options'=>$x->options,'rules'=>$x->rules,'is_public'=>(int)$x->is_public,'autoload'=>(int)$x->autoload,'status'=>(int)$x->status,'sort'=>(int)$x->sort,'updated_at'=>(string)$x->updated_at];}

    /**
     * 获取指定分组的配置列表
     */
    public function listByGroup(string $group): array
    {
        if ($group === 'payment') $this->ensurePaymentConfigs();
        $items = Config::query()
            ->where('group', $group)
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return $items->map(function (Config $item) {
            return [
                'id'          => $item->id,
                'key'         => $item->key,
                'value'       => $this->castValue($item->value, $item->type),
                'type'        => $item->type,
                'name'        => $item->name,
                'description' => $item->description,
                'options'     => $item->options,
                'rules'       => $item->rules,
                'is_public'   => (int) $item->is_public,
                'autoload'    => (int) $item->autoload,
                'sort'        => (int) $item->sort,
                'updated_at'  => $item->updated_at?->toDateTimeString(),
            ];
        })->toArray();
    }

    /**
     * 批量保存指定分组的配置
     *
     * @param string $group
     * @param array  $values  [ 'config.key' => 'new_value', ... ]
     * @param int|null $adminId
     * @return array  更新后的配置列表
     */
    public function saveGroup(string $group, array $values, ?int $adminId = null): array
    {
        if ($group === 'payment') $this->ensurePaymentConfigs();
        if ($group === 'payment' && !empty($values['payment.alipay_enabled'])) {
            Config::query()->where('key', 'payment.enabled')->update([
                'value' => '1',
                'updated_by' => $adminId,
            ]);
        }
        $configs = Config::query()
            ->where('group', $group)
            ->where('status', 1)
            ->get()
            ->keyBy('key');

        foreach ($values as $key => $value) {
            $config = $configs->get($key);
            if (!$config) {
                continue;
            }

            $normalized = $this->normalizeValue($value, $config->type);
            if ($normalized === $config->value) {
                continue;
            }

            $config->value = $normalized;
            if ($adminId) {
                $config->updated_by = $adminId;
            }
            $config->save();
        }

        (new ConfigService())->refresh();

        return $this->listByGroup($group);
    }

    private function ensurePaymentConfigs(): void
    {
        ConfigGroup::query()->firstOrCreate(['code'=>'payment_basic'], ['name'=>'支付基础设置','icon'=>'mdi-credit-card-settings-outline','description'=>'支付总开关、币种与订单有效期','status'=>1,'sort'=>70]);
        ConfigGroup::query()->firstOrCreate(['code'=>'withdraw'], ['name'=>'提现配置','icon'=>'mdi-cash-fast','description'=>'用户余额提现开关、最低金额与手续费规则','status'=>1,'sort'=>71]);
        $fields = [
            ['payment.enabled','支付总开关','boolean','0','关闭后前台不展示在线支付'],['payment.currency','结算币种','string','CNY','人民币使用 CNY'],['payment.order_expire_minutes','订单超时时间','integer','30','未支付订单失效分钟数'],
            ['payment.withdraw_enabled','余额提现','boolean','0','允许用户提交支付宝提现申请'],['payment.withdraw_min_amount','最低提现金额','decimal','10','单笔最低提现金额'],['payment.withdraw_fee_rate','提现手续费率','decimal','1','百分比，例如 1 表示 1%'],['payment.withdraw_min_fee','最低提现手续费','decimal','0','单笔最低手续费'],
            ['payment.wechat_enabled','微信支付','boolean','0','启用微信支付'],['payment.wechat_app_id','微信 AppID','string','','应用 AppID'],['payment.wechat_mch_id','微信商户号','string','','微信支付商户号'],['payment.wechat_api_key','微信 API 密钥','string','','商户 API 密钥'],['payment.wechat_cert_path','微信证书路径','string','','服务器证书绝对路径'],['payment.wechat_private_key_path','微信私钥路径','string','','服务器私钥绝对路径'],['payment.wechat_notify_url','微信回调地址','string','','异步通知地址'],
            ['payment.alipay_enabled','支付宝支付','boolean','0','启用支付宝'],['payment.alipay_app_id','支付宝 AppID','string','','开放平台应用 AppID'],['payment.alipay_private_key','支付宝应用私钥','string','','RSA 应用私钥或路径'],['payment.alipay_public_key','支付宝公钥','string','','支付宝公钥'],['payment.alipay_gateway','支付宝网关','string','https://openapi.alipay.com/gateway.do','正式或沙箱网关'],['payment.alipay_sign_type','支付宝签名方式','string','RSA2','建议 RSA2'],['payment.alipay_notify_url','支付宝异步回调','string','','服务器异步通知地址'],['payment.alipay_return_url','支付宝同步返回','string','','支付完成跳转地址'],
        ];
        foreach ($fields as $sort => [$key,$name,$type,$value,$description]) Config::query()->firstOrCreate(['key'=>$key], ['group'=>'payment','value'=>$value,'type'=>$type,'name'=>$name,'description'=>$description,'is_public'=>0,'autoload'=>1,'status'=>1,'sort'=>$sort+1]);
        Config::query()->whereIn('key', ['payment.enabled','payment.currency','payment.order_expire_minutes'])->update(['group'=>'payment_basic']);
        Config::query()->whereIn('key', ['payment.withdraw_enabled','payment.withdraw_min_amount','payment.withdraw_fee_rate','payment.withdraw_min_fee'])->update(['group'=>'withdraw']);
    }

    /**
     * 将数据库字符串值转为前端类型
     */
    private function castValue(?string $value, ?string $type): mixed
    {
        if ($value === null) {
            return $type === 'boolean' ? false : ($type === 'json' || $type === 'array' ? [] : '');
        }
        return match ($type) {
            'boolean'  => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            'integer'  => (int) $value,
            'decimal'  => (float) $value,
            'json', 'array' => json_decode($value, true) ?? [],
            default    => $value,
        };
    }

    /**
     * 将前端值转为数据库字符串
     */
    private function normalizeValue(mixed $value, ?string $type): string
    {
        return match ($type) {
            'boolean'  => $value ? '1' : '0',
            'integer'  => (string)(int) $value,
            'decimal'  => (string)(float) $value,
            'json', 'array' => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
            default    => (string)($value ?? ''),
        };
    }
}

<?php

namespace app\api\site\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\model\File;
use app\common\service\ConfigService;

class SiteService extends BasicService
{
    public function __construct(
        protected ConfigService $configs = new ConfigService()
    ) {
    }

    /**
     * C 端启动用站点基础信息（仅公开配置）
     *
     * @return array<string, mixed>
     */
    public function bootstrap(): array
    {
        $cfg = $this->configs;

        $name = $cfg->getString('site.name', 'MOODOWN');
        $title = $cfg->getString('site.title', $name);
        $seoTitle = $cfg->getString('site.seo_title', '');
        if ($seoTitle === '') {
            $seoTitle = $title;
        }

        $logoUrl = $cfg->getString('site.logo_url', '');
        $faviconUrl = $cfg->getString('site.favicon_url', '');
        $logoFileId = $cfg->getInt('site.logo_file_id', 0);
        $faviconFileId = $cfg->getInt('site.favicon_file_id', 0);

        $logo = $this->resolveAsset($logoFileId, $logoUrl);
        $favicon = $this->resolveAsset($faviconFileId, $faviconUrl);

        return [
            'name' => $name,
            'title' => $title,
            'subtitle' => $cfg->getString('site.subtitle', ''),
            'logo' => $logo,
            'favicon' => $favicon,
            'seo' => [
                'title' => $seoTitle,
                'keywords' => $cfg->getString('site.seo_keywords', ''),
                'description' => $cfg->getString('site.seo_description', ''),
            ],
            'icp_beian' => $cfg->getString('site.icp_beian', ''),
            'police_beian' => $cfg->getString('site.police_beian', ''),
            'copyright' => $cfg->getString('site.copyright', ''),
            'contact' => [
                'email' => $cfg->getString('site.contact_email', ''),
                'qq' => $cfg->getString('site.contact_qq', ''),
            ],
            'timezone' => $cfg->getString('site.timezone', 'Asia/Shanghai'),
            'language' => $cfg->getString('site.language', 'zh-CN'),
            'enabled' => $cfg->getBool('site.enabled', true),
            'maintenance_message' => $cfg->getString(
                'site.maintenance_message',
                '站点维护中，请稍后再访问'
            ),
            'features' => [
                'allow_user_submit' => $cfg->getBool('resource.allow_user_submit', false),
            ],
            'payment' => $this->paymentBootstrap($cfg),
        ];
    }

    /**
     * 前台可用支付方式（跟随后台支付配置）
     *
     * @return array{enabled:bool,currency:string,methods:list<array<string,mixed>>}
     */
    protected function paymentBootstrap(ConfigService $cfg): array
    {
        $master = $cfg->getBool('payment.enabled', false);
        $alipay = $master && $cfg->getBool('payment.alipay_enabled', false);
        $wechat = $master && $cfg->getBool('payment.wechat_enabled', false);
        // 余额支付走站内钱包，不依赖第三方网关开关
        $balance = true;

        $methods = [
            [
                'id' => 'alipay',
                'label' => '支付宝',
                'enabled' => $alipay,
                'sort' => 10,
            ],
            [
                'id' => 'wechat',
                'label' => '微信支付',
                'enabled' => $wechat,
                'sort' => 20,
            ],
            [
                'id' => 'balance',
                'label' => '余额支付',
                'enabled' => $balance,
                'sort' => 30,
            ],
        ];

        usort($methods, static fn ($a, $b) => ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0));

        return [
            'enabled' => $master || $balance,
            'currency' => $cfg->getString('payment.currency', 'CNY'),
            'methods' => $methods,
        ];
    }

    /**
     * @return array{id:?int,url:string}|null
     */
    protected function resolveAsset(int $fileId, string $fallbackUrl): ?array
    {
        if ($fileId > 0) {
            /** @var File|null $file */
            $file = File::query()->find($fileId);
            $stub = ApiPresenter::fileStub($file);
            if ($stub && ($stub['url'] !== '' || $fallbackUrl !== '')) {
                return [
                    'id' => $stub['id'],
                    'url' => $stub['url'] !== '' ? $stub['url'] : $fallbackUrl,
                ];
            }
        }

        if ($fallbackUrl !== '') {
            return [
                'id' => $fileId > 0 ? $fileId : null,
                'url' => $fallbackUrl,
            ];
        }

        return null;
    }
}

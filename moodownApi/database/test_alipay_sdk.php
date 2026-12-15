<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';
use app\common\service\ConfigService;
use Yansongda\Pay\Pay;
$c = new ConfigService();
$required = ['payment.alipay_app_id','payment.alipay_private_key','payment.alipay_public_key','payment.alipay_notify_url'];
foreach ($required as $key) if (trim($c->getString($key)) === '') throw new RuntimeException("missing {$key}");
Pay::clear();
$pay = Pay::alipay(['alipay'=>['default'=>[
    'app_id'=>$c->getString('payment.alipay_app_id'),
    'app_secret_cert'=>$c->getString('payment.alipay_private_key'),
    'alipay_public_cert_path'=>$c->getString('payment.alipay_public_key'),
    'app_public_cert_sn'=>'normal-key-mode','alipay_root_cert_sn'=>'normal-key-mode',
    'return_url'=>$c->getString('payment.alipay_return_url'),'notify_url'=>$c->getString('payment.alipay_notify_url'),
    'mode'=>Pay::MODE_NORMAL,
]]]);
$response=$pay->web(['out_trade_no'=>'SDKTEST'.date('ymdHis'),'total_amount'=>'0.01','subject'=>'Moodown 支付配置测试']);
$html=(string)$response->getBody();
if (!str_contains($html,'alipay.trade.page.pay') || !str_contains($html,'sign_type')) throw new RuntimeException('invalid alipay form');
echo 'alipay sdk form/sign test ok, html bytes=',strlen($html),PHP_EOL;

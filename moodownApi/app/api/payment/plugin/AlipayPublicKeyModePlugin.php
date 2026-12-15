<?php

namespace app\api\payment\plugin;

use Closure;
use Yansongda\Artful\Contract\PluginInterface;
use Yansongda\Artful\Rocket;

/** 普通公钥模式不发送证书模式专用的两个序列号。 */
class AlipayPublicKeyModePlugin implements PluginInterface
{
    public function assembly(Rocket $rocket, Closure $next): Rocket
    {
        $rocket->getPayload()?->forget('app_cert_sn');
        $rocket->getPayload()?->forget('alipay_root_cert_sn');
        return $next($rocket);
    }
}

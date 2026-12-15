<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use support\Redis;
use Throwable;

/**
 * 图形验证码：登录密码错误达到阈值后强制校验。
 * 验证码只存 Redis，一次性使用，默认 3 分钟有效；Redis 不可用时降级为不要求验证码。
 */
class CaptchaService
{
    /** 验证码有效期（秒） */
    public const TTL = 180;

    /** 去掉 0/O/1/I 等易混字符 */
    protected const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected string $prefix = 'moodown:captcha:';

    protected RateLimitService $rateLimit;

    public function __construct(?RateLimitService $rateLimit = null)
    {
        $this->rateLimit = $rateLimit ?: new RateLimitService();
    }

    /**
     * @return array{token:string,image:string,expires_in:int}
     */
    public function issue(string $scene = 'login'): array
    {
        $code = $this->randomCode(4);
        $token = bin2hex(random_bytes(16));

        try {
            Redis::setex($this->prefix . $token, self::TTL, strtoupper($code));
        } catch (Throwable $e) {
            // 验证码存不下时不阻断登录（否则整个站都登不进来）
            throw new BusinessException('验证码服务暂不可用，请稍后重试', 50301);
        }

        return [
            'token' => $token,
            'image' => $this->render($code),
            'expires_in' => self::TTL,
            'scene' => $scene,
        ];
    }

    /**
     * 校验并立即销毁（无论对错），避免同一张图被反复试。
     */
    public function verify(?string $token, ?string $code): bool
    {
        $token = trim((string)$token);
        $code = strtoupper(trim((string)$code));
        if ($token === '' || $code === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
            return false;
        }

        $key = $this->prefix . $token;
        try {
            $stored = Redis::get($key);
            Redis::del($key);
        } catch (Throwable) {
            return false;
        }

        if (!is_string($stored) || $stored === '') {
            return false;
        }

        return hash_equals(strtoupper($stored), $code);
    }

    /**
     * 端口级限流：同一 IP 短时间内狂刷验证码接口时拒绝。
     */
    public function guardIssueRate(string $ip): void
    {
        $count = $this->rateLimit->hit('captcha:issue:ip:' . ($ip !== '' ? $ip : 'unknown'), 600);
        if ($count !== null && $count > 40) {
            throw new BusinessException('验证码请求过于频繁，请稍后再试', 42901);
        }
    }

    protected function randomCode(int $length): string
    {
        $max = strlen(self::CHARS) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * 无需字体文件：用 GD 内置字体绘制后放大，附带干扰线/噪点。
     */
    protected function render(string $code): string
    {
        $width = 120;
        $height = 40;

        if (!function_exists('imagecreatetruecolor')) {
            // 没装 GD 时退化为文本提示（前端仍可输入，只是看不清图）
            return '';
        }

        $canvas = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($canvas, 244, 247, 251);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $bg);

        // 干扰线
        for ($i = 0; $i < 5; $i++) {
            $lineColor = imagecolorallocate($canvas, random_int(150, 210), random_int(160, 215), random_int(180, 230));
            imageline(
                $canvas,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $lineColor
            );
        }

        // 噪点
        for ($i = 0; $i < 90; $i++) {
            $dotColor = imagecolorallocate($canvas, random_int(120, 220), random_int(130, 220), random_int(150, 230));
            imagesetpixel($canvas, random_int(0, $width - 1), random_int(0, $height - 1), $dotColor);
        }

        // 字符
        $chars = str_split($code);
        foreach ($chars as $index => $char) {
            $color = imagecolorallocate($canvas, random_int(20, 70), random_int(60, 120), random_int(110, 180));
            $x = 14 + $index * 24 + random_int(-2, 2);
            $y = random_int(6, 14);
            imagechar($canvas, 5, $x, $y, $char, $color);
            imagechar($canvas, 5, $x + 1, $y + 1, $char, $color);
        }

        // 放大两倍，让内置字体不那么工整
        $scaled = imagecreatetruecolor($width * 2, $height * 2);
        imagecopyresampled($scaled, $canvas, 0, 0, 0, 0, $width * 2, $height * 2, $width, $height);
        imagedestroy($canvas);

        ob_start();
        imagepng($scaled);
        $binary = (string)ob_get_clean();
        imagedestroy($scaled);

        return 'data:image/png;base64,' . base64_encode($binary);
    }
}

<?php

namespace app\api\auth\service;

use app\api\support\ApiPresenter;
use app\api\support\UserNameRules;
use app\common\exception\BusinessException;
use app\common\exception\UnauthorizedException;
use app\common\model\User;
use app\common\model\UserLoginLog;
use app\common\model\UserSession;
use app\common\service\AuthRiskService;
use app\common\service\CaptchaService;
use app\common\service\EmailVerificationCodeService;
use app\common\service\JwtService;
use support\Db;
use support\Request;

class AuthService
{
    public const SCENE_PASSWORD = 'password';
    public const SCENE_EMAIL_CODE = 'email_code';

    public function __construct(
        protected JwtService $jwt = new JwtService(),
        protected EmailVerificationCodeService $emailCodeService = new EmailVerificationCodeService(),
        protected AuthRiskService $riskService = new AuthRiskService(),
        protected CaptchaService $captchaService = new CaptchaService()
    ) {
    }

    /**
     * @return array{expires_in:int,resend_after:int}
     */
    public function sendEmailCode(string $email, string $purpose, Request $request): array
    {
        $email = strtolower(trim($email));
        $purpose = strtolower(trim($purpose));
        $ip = $request->getRealIp();
        $ua = (string)$request->header('user-agent', '');

        if ($purpose === EmailVerificationCodeService::PURPOSE_REGISTER) {
            if ($this->findUserByEmail($email, true)) {
                throw new BusinessException('该邮箱已注册', 42201);
            }
        }

        if ($purpose === EmailVerificationCodeService::PURPOSE_LOGIN) {
            $user = $this->findUserByEmail($email);
            if (!$user) {
                throw new BusinessException('该邮箱未注册', 42202);
            }
            if ((int)$user->status !== 1) {
                throw new BusinessException('账号不可用', 40103);
            }
        }

        $userId = isset($user) ? (int)$user->id : null;

        return $this->emailCodeService->sendCode($email, $purpose, $ip, $userId, $ua);
    }

    public function verifyEmailCode(string $email, string $purpose, string $code, Request $request): bool
    {
        return $this->emailCodeService->verifyCode(
            $email,
            $purpose,
            $code,
            $request->getRealIp(),
            (string)$request->header('user-agent', '')
        );
    }

    /**
     * 邮箱验证码注册，成功后直接登录发 token。
     *
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function register(string $email, string $code, string $password, Request $request): array
    {
        $email = strtolower(trim($email));
        $this->riskService->assertHoneypotEmpty($request, $email);

        if ($this->findUserByEmail($email, true)) {
            throw new BusinessException('该邮箱已注册', 42201);
        }

        $this->emailCodeService->verifyCode(
            $email,
            EmailVerificationCodeService::PURPOSE_REGISTER,
            $code,
            $request->getRealIp(),
            (string)$request->header('user-agent', '')
        );

        $now = date('Y-m-d H:i:s');
        $local = $this->emailLocalPart($email);

        /** @var User $user */
        $user = Db::connection()->transaction(function () use ($email, $password, $request, $now, $local) {
            $user = User::query()->create([
                'username' => $this->generateUsername($email),
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'nickname' => UserNameRules::uniqueNicknameForCreate(
                    mb_substr($local, 0, UserNameRules::MAX_LENGTH),
                    'MOO用户'
                ),
                'email' => $email,
                'email_verified_at' => $now,
                'gender' => 0,
                'bio' => '',
                'status' => 1,
                'register_source' => 'web',
                'register_ip' => $request->getRealIp(),
                'password_changed_at' => $now,
            ]);

            return $user;
        });

        return $this->issueAuthResponse($user, $request, self::SCENE_EMAIL_CODE, $email, true);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function login(string $scene, array $params, Request $request): array
    {
        $scene = strtolower(trim($scene));

        return match ($scene) {
            self::SCENE_PASSWORD => $this->loginByPassword(
                (string)($params['account'] ?? ''),
                (string)($params['password'] ?? ''),
                $request
            ),
            self::SCENE_EMAIL_CODE => $this->loginByEmailCode(
                (string)($params['email'] ?? ''),
                (string)($params['code'] ?? ''),
                $request
            ),
            default => throw new BusinessException('不支持的登录场景', 42203),
        };
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    protected function loginByPassword(string $account, string $password, Request $request): array
    {
        $account = trim($account);
        if ($account === '' || $password === '') {
            throw new BusinessException('账号或密码错误', 40102);
        }

        $user = $this->findUserByAccount($account);
        $lockKey = $user ? 'user:' . $user->id : $this->accountLockKey($account);
        $this->riskService->assertPasswordNotLocked($lockKey, $request, false);

        // 第一次密码错误之后，后续尝试必须带图形验证码，挡住脚本撞库
        if ($this->riskService->requiresCaptcha($lockKey, false)) {
            $token = (string)$request->post('captcha_token', '');
            $code = (string)$request->post('captcha_code', '');
            if (!$this->captchaService->verify($token, $code)) {
                $this->writeLoginLog($user?->id ? (int)$user->id : null, $account, self::SCENE_PASSWORD, false, '验证码错误', $request);
                throw new BusinessException(
                    $token === '' || $code === '' ? '请输入图形验证码' : '图形验证码错误',
                    40105,
                    ['require_captcha' => true]
                );
            }
        }

        if (!$user) {
            $this->riskService->recordPasswordFailure($lockKey, $request, $account);
            $this->writeLoginLog(null, $account, self::SCENE_PASSWORD, false, '账号不存在', $request);
            throw new BusinessException('账号或密码错误', 40102);
        }

        if ((int)$user->status !== 1) {
            $this->writeLoginLog((int)$user->id, $account, self::SCENE_PASSWORD, false, '账号不可用', $request);
            throw new BusinessException('账号不可用', 40103);
        }

        $hash = (string)($user->getAttributes()['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            $this->riskService->recordPasswordFailure($lockKey, $request, $account);
            $this->writeLoginLog((int)$user->id, $account, self::SCENE_PASSWORD, false, '密码错误', $request);
            throw new BusinessException('账号或密码错误', 40102);
        }

        $this->riskService->clearPasswordFailures($lockKey);

        return $this->issueAuthResponse($user, $request, self::SCENE_PASSWORD, $account, true);
    }

    protected function accountLockKey(string $account): string
    {
        $account = trim($account);
        if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
            return 'email:' . strtolower($account);
        }

        return 'username:' . strtolower($account);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    protected function loginByEmailCode(string $email, string $code, Request $request): array
    {
        $email = strtolower(trim($email));
        if ($email === '' || $code === '') {
            throw new BusinessException('邮箱或验证码错误', 40102);
        }

        $user = $this->findUserByEmail($email);
        if (!$user) {
            $this->writeLoginLog(null, $email, self::SCENE_EMAIL_CODE, false, '邮箱未注册', $request);
            throw new BusinessException('该邮箱未注册', 42202);
        }

        if ((int)$user->status !== 1) {
            $this->writeLoginLog((int)$user->id, $email, self::SCENE_EMAIL_CODE, false, '账号不可用', $request);
            throw new BusinessException('账号不可用', 40103);
        }

        try {
            $this->emailCodeService->verifyCode(
                $email,
                EmailVerificationCodeService::PURPOSE_LOGIN,
                $code,
                $request->getRealIp(),
                (string)$request->header('user-agent', '')
            );
        } catch (BusinessException $e) {
            $this->writeLoginLog((int)$user->id, $email, self::SCENE_EMAIL_CODE, false, $e->getMessage(), $request);
            throw $e;
        }

        if (!$user->email_verified_at) {
            $user->email_verified_at = date('Y-m-d H:i:s');
            $user->save();
        }

        return $this->issueAuthResponse($user, $request, self::SCENE_EMAIL_CODE, $email, true);
    }

    public function authenticate(Request $request): User
    {
        [$user] = $this->authenticateWithSession($request);
        return $user;
    }

    /**
     * 可选登录：有合法 Bearer 则返回用户，否则 null（不抛错）
     */
    public function tryAuthenticate(Request $request): ?User
    {
        try {
            return $this->authenticate($request);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{user:array}
     */
    public function me(Request $request): array
    {
        return [
            'user' => $this->formatUser($this->authenticate($request)),
        ];
    }

    public function logout(Request $request): void
    {
        [, $session] = $this->authenticateWithSession($request);
        $session->revoked_at = date('Y-m-d H:i:s');
        $session->revoke_reason = 'logout';
        $session->save();
    }

    /**
     * 用 refresh_token 换发新的 access/refresh（旋转会话）。
     * refresh_token 格式：{token_id}.{secret}
     *
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    public function refresh(string $refreshToken, Request $request): array
    {
        $refreshToken = trim($refreshToken);
        $parts = explode('.', $refreshToken, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new UnauthorizedException('刷新令牌无效');
        }

        [$tokenId] = $parts;

        /** @var UserSession|null $session */
        $session = UserSession::query()->where('token_id', $tokenId)->first();
        if (
            !$session
            || $session->revoked_at
            || !password_verify($refreshToken, (string)$session->refresh_token_hash)
        ) {
            throw new UnauthorizedException('刷新令牌无效或已失效');
        }

        if ($session->expires_at && strtotime((string)$session->expires_at) < time()) {
            throw new UnauthorizedException('登录已过期，请重新登录');
        }

        /** @var User|null $user */
        $user = User::query()->find((int)$session->user_id);
        if (!$user || (int)$user->status !== 1) {
            throw new UnauthorizedException('用户不存在或已禁用');
        }

        return $this->rotateSession($session, $user, $request);
    }

    /**
     * @return array{0:User,1:UserSession}
     */
    protected function authenticateWithSession(Request $request): array
    {
        $token = $this->extractBearerToken($request);
        if ($token === '') {
            throw new UnauthorizedException('请先登录');
        }

        $payload = $this->jwt->decode($token);
        if (($payload->typ ?? '') !== 'user') {
            throw new UnauthorizedException('无效的用户凭证');
        }

        $userId = (int)($payload->sub ?? 0);
        $tokenId = (string)($payload->jti ?? '');
        if ($userId <= 0 || $tokenId === '') {
            throw new UnauthorizedException('无效的用户凭证');
        }

        /** @var UserSession|null $session */
        $session = UserSession::query()
            ->where('token_id', $tokenId)
            ->where('user_id', $userId)
            ->first();

        if (!$session || $session->revoked_at) {
            throw new UnauthorizedException('登录已失效，请重新登录');
        }

        if ($session->expires_at && strtotime((string)$session->expires_at) < time()) {
            throw new UnauthorizedException('登录已过期，请重新登录');
        }

        /** @var User|null $user */
        $user = User::query()->find($userId);
        if (!$user || (int)$user->status !== 1) {
            throw new UnauthorizedException('用户不存在或已禁用');
        }

        $session->last_active_at = date('Y-m-d H:i:s');
        $session->save();

        return [$user, $session];
    }

    /**
     * 兜底：历史上没有昵称（空字符串）的账号，登录时补一个默认昵称，
     * 保证前台评论 @提及、作者名等场景都显示昵称而不是用户名/编号。
     */
    protected function ensureNickname(User $user): void
    {
        if (trim((string)$user->nickname) !== '') {
            return;
        }

        $user->nickname = UserNameRules::uniqueNicknameForCreate('MOO用户', 'MOO用户');
        $user->save();
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    protected function issueAuthResponse(
        User $user,
        Request $request,
        string $loginType,
        string $loginAccount,
        bool $logSuccess
    ): array {
        $this->ensureNickname($user);

        $accessTtl = (int)config('jwt.user_ttl', 7200);
        $refreshTtl = (int)config('jwt.user_refresh_ttl', 2592000);
        $tokenId = $this->uuid();
        $refreshToken = $this->makeRefreshToken($tokenId);
        $now = date('Y-m-d H:i:s');

        UserSession::query()->create([
            'user_id' => $user->id,
            'token_id' => $tokenId,
            'refresh_token_hash' => password_hash($refreshToken, PASSWORD_BCRYPT),
            'device_id' => (string)($request->header('x-device-id') ?: ''),
            'device_name' => (string)($request->header('x-device-name') ?: ''),
            'device_type' => (string)($request->header('x-device-type') ?: ''),
            'browser' => '',
            'operating_system' => '',
            'ip_address' => $request->getRealIp(),
            'user_agent' => (string)$request->header('user-agent', ''),
            'last_active_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', time() + $refreshTtl),
            'revoked_at' => null,
            'revoke_reason' => '',
        ]);

        $user->last_login_ip = $request->getRealIp();
        $user->last_login_at = $now;
        $user->save();

        if ($logSuccess) {
            $this->writeLoginLog((int)$user->id, $loginAccount, $loginType, true, null, $request);
        }

        return $this->buildTokenPayload($user, $tokenId, $refreshToken, $accessTtl);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    protected function rotateSession(UserSession $session, User $user, Request $request): array
    {
        $accessTtl = (int)config('jwt.user_ttl', 7200);
        $refreshTtl = (int)config('jwt.user_refresh_ttl', 2592000);
        $tokenId = $this->uuid();
        $refreshToken = $this->makeRefreshToken($tokenId);
        $now = date('Y-m-d H:i:s');

        $session->token_id = $tokenId;
        $session->refresh_token_hash = password_hash($refreshToken, PASSWORD_BCRYPT);
        $session->last_active_at = $now;
        $session->expires_at = date('Y-m-d H:i:s', time() + $refreshTtl);
        $session->ip_address = $request->getRealIp();
        $session->user_agent = (string)$request->header('user-agent', '');
        $session->revoked_at = null;
        $session->revoke_reason = '';
        $session->save();

        return $this->buildTokenPayload($user, $tokenId, $refreshToken, $accessTtl);
    }

    /**
     * @return array{access_token:string,refresh_token:string,token_type:string,expires_in:int,user:array}
     */
    protected function buildTokenPayload(User $user, string $tokenId, string $refreshToken, int $accessTtl): array
    {
        $accessToken = $this->jwt->encode([
            'typ' => 'user',
            'sub' => (string)$user->id,
            'jti' => $tokenId,
            'username' => (string)$user->username,
        ], $accessTtl);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTtl,
            'user' => $this->formatUser($user),
        ];
    }

    protected function makeRefreshToken(string $tokenId): string
    {
        return $tokenId . '.' . bin2hex(random_bytes(32));
    }

    protected function formatUser(User $user): array
    {
        return ApiPresenter::formatUser($user);
    }

    protected function findUserByEmail(string $email, bool $withTrashed = false): ?User
    {
        $query = $withTrashed ? User::withTrashed() : User::query();

        /** @var User|null $user */
        $user = $query->where('email', strtolower(trim($email)))->first();

        return $user;
    }

    protected function findUserByAccount(string $account): ?User
    {
        $account = trim($account);
        $query = User::query();

        if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
            /** @var User|null $user */
            $user = $query->where('email', strtolower($account))->first();
            return $user;
        }

        /** @var User|null $user */
        $user = $query->where('username', $account)->first();

        return $user;
    }

    protected function generateUsername(string $email): string
    {
        $base = preg_replace('/[^a-zA-Z0-9_]/', '', $this->emailLocalPart($email)) ?: 'user';
        $base = substr($base, 0, 40);
        $candidate = $base;
        $i = 0;

        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $i++;
            if ($i > 50) {
                return 'u' . bin2hex(random_bytes(4));
            }
            $suffix = (string)$i;
            $candidate = substr($base, 0, 50 - strlen($suffix)) . $suffix;
        }

        return $candidate;
    }

    protected function emailLocalPart(string $email): string
    {
        $pos = strpos($email, '@');
        return $pos === false ? $email : substr($email, 0, $pos);
    }

    protected function writeLoginLog(
        ?int $userId,
        string $account,
        string $loginType,
        bool $success,
        ?string $failureReason,
        Request $request
    ): void {
        UserLoginLog::query()->create([
            'user_id' => $userId,
            'login_account' => mb_substr($account, 0, 191),
            'login_type' => $loginType === self::SCENE_EMAIL_CODE ? 'email' : 'password',
            'status' => $success ? 1 : 0,
            'failure_reason' => $failureReason ? mb_substr($failureReason, 0, 255) : '',
            'ip_address' => $request->getRealIp(),
            'user_agent' => mb_substr((string)$request->header('user-agent', ''), 0, 500),
            'device' => (string)($request->header('x-device-name') ?: ''),
            'browser' => '',
            'operating_system' => '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function extractBearerToken(Request $request): string
    {
        $header = (string)$request->header('authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return trim($matches[1]);
        }

        return trim((string)$request->header('token', ''));
    }

    protected function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

<?php

namespace app\admin\auth\service;

use app\common\exception\BusinessException;
use app\common\exception\UnauthorizedException;
use app\common\model\AdminSession;
use app\common\model\AdminUser;
use app\common\model\User;
use app\common\service\AdminAuditService;
use app\common\service\AdminCapabilityService;
use app\common\service\CaptchaService;
use app\common\service\JwtService;
use support\Request;
use Throwable;

class AuthService
{
    public function __construct(
        protected JwtService $jwt = new JwtService(),
        protected AdminAuditService $audit = new AdminAuditService(),
        protected CaptchaService $captchaService = new CaptchaService()
    ) {}

    public function login(string $username, string $password, Request $request): array
    {
        $result = 'ok'; $error = ''; $user = null; $legacy = null;
        try {
            $this->audit->assertLoginAllowed($username, $request);

            // 第一次密码错误之后，后续尝试必须带图形验证码
            if ($this->audit->requiresCaptcha($username)) {
                $token = (string)$request->post('captcha_token', '');
                $code = (string)$request->post('captcha_code', '');
                if (!$this->captchaService->verify($token, $code)) {
                    $result = 'fail'; $error = 'captcha';
                    throw new BusinessException(
                        $token === '' || $code === '' ? '请输入图形验证码' : '图形验证码错误',
                        40105,
                        ['require_captcha' => true]
                    );
                }
            }

            [$user, $legacy] = $this->resolveLoginIdentity($username);
            if (!$user) { $result = 'fail'; $error = 'user_not_found'; $this->failLogin($username, $request); }
            if ((int)$user->status !== 1 || ($legacy && (int)$legacy->status !== 1)) {
                $result = 'fail'; $error = 'disabled'; $this->audit->recordLoginFailure($username, $request);
                throw new BusinessException('账号已被禁用', 40103);
            }
            $userHash = (string)($user->getAttributes()['password_hash'] ?? '');
            $legacyHash = (string)($legacy?->getAttributes()['password_hash'] ?? '');
            // 迁移期兼容旧后台密码；登录后的身份始终是 mo_users.id。
            if (!(($userHash !== '' && password_verify($password, $userHash)) || ($legacyHash !== '' && password_verify($password, $legacyHash)))) {
                $result = 'fail'; $error = 'bad_password'; $this->failLogin($username, $request);
            }
            if (!(new AdminCapabilityService())->userCan((int)$user->id, 'admin.access')) {
                $result = 'fail'; $error = 'no_admin_access';
                throw new BusinessException('该账号没有后台访问权限', 40301);
            }

            $this->audit->clearLoginFailures($username, $request);
            $accessTtl = (int)config('jwt.admin_ttl', 7200); $refreshTtl = (int)config('jwt.admin_refresh_ttl', 604800);
            $tokenId = $this->uuid(); $refreshToken = $this->makeRefreshToken($tokenId); $now = date('Y-m-d H:i:s');
            AdminSession::query()->create([
                'admin_id' => $legacy?->id, 'user_id' => $user->id, 'token_id' => $tokenId,
                'refresh_token_hash' => password_hash($refreshToken, PASSWORD_BCRYPT),
                'device_id' => (string)($request->header('x-device-id') ?: ''),
                'device_name' => (string)($request->header('x-device-name') ?: ''),
                'browser' => '', 'operating_system' => '', 'ip_address' => $request->getRealIp(),
                'user_agent' => (string)$request->header('user-agent', ''), 'last_active_at' => $now,
                'expires_at' => date('Y-m-d H:i:s', time() + $refreshTtl), 'revoked_at' => null, 'revoke_reason' => '',
            ]);
            $user->last_login_ip = $request->getRealIp(); $user->last_login_at = $now; $user->save();
            if ($legacy) { $legacy->last_login_ip = $request->getRealIp(); $legacy->last_login_at = $now; $legacy->save(); }
            return $this->buildTokenPayload($user, $legacy, $tokenId, $refreshToken, $accessTtl);
        } catch (Throwable $e) {
            if ($result === 'ok') { $result = 'fail'; $error = $e instanceof BusinessException && (int)$e->getCode() === 40104 ? 'rate_limited' : ($error ?: $e->getMessage()); }
            throw $e;
        } finally {
            $this->audit->writeLoginLog($legacy?->id ? (int)$legacy->id : null, $username, 'password', $result === 'ok', $this->audit->loginFailureReason($error), $request, $user?->id ? (int)$user->id : null);
        }
    }

    public function authenticate(Request $request): User { return $this->authenticateIdentity($request)['user']; }

    /** @return array{user:User,legacy_admin:?AdminUser,session:AdminSession} */
    public function authenticateIdentity(Request $request): array
    {
        $token = $this->extractBearerToken($request);
        if ($token === '') throw new UnauthorizedException('请先登录');
        $payload = $this->jwt->decode($token);
        if (($payload->typ ?? '') !== 'admin') throw new UnauthorizedException('无效的管理员凭证');
        $userId = (int)($payload->sub ?? 0); $tokenId = (string)($payload->jti ?? '');
        if ($userId <= 0 || $tokenId === '') throw new UnauthorizedException('无效的管理员凭证');
        $session = AdminSession::query()->where('token_id', $tokenId)->where('user_id', $userId)->first();
        if (!$session || $session->revoked_at) throw new UnauthorizedException('登录已失效，请重新登录');
        if ($session->expires_at && strtotime((string)$session->expires_at) < time()) throw new UnauthorizedException('登录已过期，请重新登录');
        $user = User::query()->find($userId);
        if (!$user || (int)$user->status !== 1) throw new UnauthorizedException('用户不存在或已禁用');
        if (!(new AdminCapabilityService())->userCan($userId, 'admin.access')) throw new UnauthorizedException('后台访问权限已被收回');
        $legacy = $session->admin_id ? AdminUser::query()->find((int)$session->admin_id) : null;
        $session->last_active_at = date('Y-m-d H:i:s'); $session->save();
        return ['user' => $user, 'legacy_admin' => $legacy, 'session' => $session];
    }

    public function me(Request $request): array
    {
        $identity = $this->authenticateIdentity($request);
        return ['admin' => $this->formatAdmin($identity['user'], $identity['legacy_admin'])];
    }
    public function logout(Request $request): void
    {
        $session = $this->authenticateIdentity($request)['session'];
        $session->revoked_at = date('Y-m-d H:i:s'); $session->revoke_reason = 'logout'; $session->save();
    }
    public function refresh(string $refreshToken, Request $request): array
    {
        $parts = explode('.', trim($refreshToken), 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') throw new UnauthorizedException('刷新令牌无效');
        $session = AdminSession::query()->where('token_id', $parts[0])->first();
        if (!$session || $session->revoked_at || !password_verify($refreshToken, (string)$session->refresh_token_hash)) throw new UnauthorizedException('刷新令牌无效或已失效');
        if ($session->expires_at && strtotime((string)$session->expires_at) < time()) throw new UnauthorizedException('登录已过期，请重新登录');
        $user = User::query()->find((int)$session->user_id);
        if (!$user || (int)$user->status !== 1 || !(new AdminCapabilityService())->userCan((int)$user->id, 'admin.access')) throw new UnauthorizedException('管理员不存在、已禁用或权限已收回');
        $legacy = $session->admin_id ? AdminUser::query()->find((int)$session->admin_id) : null;
        return $this->rotateSession($session, $user, $legacy, $request);
    }

    protected function resolveLoginIdentity(string $login): array
    {
        $login = trim($login);
        $user = User::query()->where(function ($query) use ($login) { $query->where('username', $login)->orWhere('email', $login)->orWhere('mobile', $login); })->first();
        $legacy = AdminUser::query()->where('username', $login)->first();
        if (!$user && $legacy?->user_id) $user = User::query()->find((int)$legacy->user_id);
        if ($user && !$legacy) $legacy = AdminUser::query()->where('user_id', $user->id)->first();
        return [$user, $legacy];
    }
    protected function failLogin(string $username, Request $request): never
    {
        if ($this->audit->recordLoginFailure($username, $request)) throw new BusinessException('登录失败次数过多，请稍后再试', 40104);
        throw new BusinessException('用户名或密码错误', 40102);
    }
    protected function rotateSession(AdminSession $session, User $user, ?AdminUser $legacy, Request $request): array
    {
        $accessTtl = (int)config('jwt.admin_ttl', 7200); $refreshTtl = (int)config('jwt.admin_refresh_ttl', 604800);
        $tokenId = $this->uuid(); $refreshToken = $this->makeRefreshToken($tokenId);
        $session->token_id = $tokenId; $session->refresh_token_hash = password_hash($refreshToken, PASSWORD_BCRYPT);
        $session->last_active_at = date('Y-m-d H:i:s'); $session->expires_at = date('Y-m-d H:i:s', time() + $refreshTtl);
        $session->ip_address = $request->getRealIp(); $session->user_agent = (string)$request->header('user-agent', '');
        $session->revoked_at = null; $session->revoke_reason = ''; $session->save();
        return $this->buildTokenPayload($user, $legacy, $tokenId, $refreshToken, $accessTtl);
    }
    protected function buildTokenPayload(User $user, ?AdminUser $legacy, string $tokenId, string $refreshToken, int $accessTtl): array
    {
        $accessToken = $this->jwt->encode(['typ' => 'admin', 'sub' => (string)$user->id, 'jti' => $tokenId, 'username' => $user->username, 'legacy_admin_id' => $legacy?->id], $accessTtl);
        return ['access_token' => $accessToken, 'refresh_token' => $refreshToken, 'token_type' => 'Bearer', 'expires_in' => $accessTtl, 'admin' => $this->formatAdmin($user, $legacy)];
    }
    protected function formatAdmin(User $user, ?AdminUser $legacy): array
    {
        $permissions = new AdminCapabilityService(); $roles = $permissions->roles((int)$user->id);
        return ['id' => (int)$user->id, 'user_id' => (int)$user->id, 'legacy_admin_id' => $legacy?->id ? (int)$legacy->id : null,
            'username' => $user->username, 'nickname' => $user->nickname, 'email' => $user->email, 'avatar_file_id' => $user->avatar_file_id,
            'is_super' => in_array('administrator', $roles, true) ? 1 : 0, 'status' => (int)$user->status,
            'roles' => $roles, 'capabilities' => $permissions->capabilities((int)$user->id)];
    }
    protected function makeRefreshToken(string $tokenId): string { return $tokenId . '.' . bin2hex(random_bytes(32)); }
    protected function extractBearerToken(Request $request): string
    {
        $header = (string)$request->header('authorization', '');
        return preg_match('/^Bearer\s+(.+)$/i', $header, $matches) ? trim($matches[1]) : trim((string)$request->header('token', ''));
    }
    protected function uuid(): string
    {
        $data = random_bytes(16); $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

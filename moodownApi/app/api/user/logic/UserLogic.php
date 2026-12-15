<?php

namespace app\api\user\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use support\Request;

class UserLogic extends BasicLogic
{
    public function publicProfile(int $userId, ?int $viewerId, int $page, int $pageSize): array { return $this->service->publicProfile($userId, $viewerId, $page, $pageSize); }
    public function toggleFollow(int $viewerId, int $userId): array { return $this->service->toggleFollow($viewerId, $userId); }
    public function search(string $keyword, int $limit, ?int $excludeId = null): array { return $this->service->search($keyword, $limit, $excludeId); }
    /** 需登录：路由组已挂 ApiAuthMiddleware */

    public function overview(Request $request): array
    {
        return $this->service->overview(ApiPresenter::authId($request));
    }

    public function assets(Request $request, array $params): array
    {
        return $this->service->assets(
            ApiPresenter::authId($request),
            (string)($params['type'] ?? 'favorites'),
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 10)
        );
    }

    public function orders(Request $request, array $params): array
    {
        return $this->service->orders(
            ApiPresenter::authId($request),
            (string)($params['status'] ?? 'all'),
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 10)
        );
    }

    public function updateProfile(Request $request, array $params): array
    {
        return $this->service->updateProfile(ApiPresenter::authId($request), $params);
    }

    public function verification(Request $request): array { return $this->service->verification(ApiPresenter::authId($request)); }
    public function applyVerification(Request $request, array $params): array { return $this->service->applyVerification(ApiPresenter::authId($request), $params); }
    public function cancelVerification(Request $request): void { $this->service->cancelVerification(ApiPresenter::authId($request)); }
}

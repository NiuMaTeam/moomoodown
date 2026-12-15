<?php

namespace app\api\resource\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use app\common\exception\BusinessException;
use support\Request;

class ResourceLogic extends BasicLogic
{
    public function list(array $filters, int $page, int $pageSize): array
    {
        return $this->service->listResources($filters, $page, $pageSize);
    }

    public function detail(int $id, Request $request): array
    {
        return $this->service->detail($id, ApiPresenter::userId($request));
    }

    public function chapters(int $id): array
    {
        return $this->service->chapters($id);
    }

    public function chapter(int $id, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        return $this->service->chapter($id, $userId, ApiPresenter::isActiveMember($userId));
    }

    public function access(int $id, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        $isMember = ApiPresenter::isActiveMember($userId);

        return $this->service->access($id, $userId, $isMember);
    }

    public function downloadLinks(int $id, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        $isMember = ApiPresenter::isActiveMember($userId);

        return $this->service->issueDownloadLinks(
            $id,
            $userId,
            $isMember,
            $request,
            trim((string)$request->post('access_password', ''))
        );
    }

    public function hiddenContent(int $id, string $blockId, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) throw new BusinessException('请先登录', 40301);
        return $this->service->hiddenContent($id, $blockId, $userId, ApiPresenter::isActiveMember($userId));
    }

    public function recordView(int $id, array $data, Request $request): array
    {
        return $this->service->recordView(
            $id,
            ApiPresenter::userId($request),
            (string)($data['visitor_key'] ?? ''),
            $request
        );
    }

    public function toggleLike(int $id, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new BusinessException('请先登录', 40301);
        }

        return $this->service->toggleLike($id, $userId);
    }

    public function toggleFavorite(int $id, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new BusinessException('请先登录', 40301);
        }

        return $this->service->toggleFavorite($id, $userId);
    }

    public function recordShare(int $id, array $data, Request $request): array
    {
        return $this->service->recordShare(
            $id,
            ApiPresenter::userId($request),
            (string)($data['channel'] ?? 'share'),
            $request
        );
    }
}

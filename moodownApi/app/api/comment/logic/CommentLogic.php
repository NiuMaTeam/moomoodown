<?php

namespace app\api\comment\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use support\Request;

class CommentLogic extends BasicLogic
{
    public function listForResource(int $resourceId, array $params, Request $request): array
    {
        return $this->service->listForResource(
            $resourceId,
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 20),
            ApiPresenter::userId($request)
        );
    }

    public function createComment(int $resourceId, array $data, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new \app\common\exception\BusinessException('请先登录', 40301);
        }

        return $this->service->createComment($resourceId, $userId, $data, $request);
    }

    public function toggleLike(int $commentId, Request $request): array
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new \app\common\exception\BusinessException('请先登录', 40301);
        }

        return $this->service->toggleLike($commentId, $userId);
    }
}

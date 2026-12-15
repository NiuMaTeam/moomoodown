<?php

namespace app\api\notification\logic;

use app\api\support\ApiPresenter;
use app\common\BasicLogic;
use app\common\exception\BusinessException;
use support\Request;

class NotificationLogic extends BasicLogic
{
    public function list(Request $request, array $params): array
    {
        return $this->service->list(
            $this->requireUserId($request),
            $params,
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 20)
        );
    }

    public function unreadCount(Request $request): array
    {
        return [
            'unread_count' => $this->service->unreadCount($this->requireUserId($request)),
        ];
    }

    public function markRead(Request $request, array $params): array
    {
        $ids = null;
        if (!empty($params['ids']) && is_array($params['ids'])) {
            $ids = $params['ids'];
        } elseif (!empty($params['all'])) {
            $ids = null;
        } elseif (isset($params['id'])) {
            $ids = [(int)$params['id']];
        } else {
            // 未传 ids/all 时默认全部已读
            $ids = null;
        }

        return $this->service->markRead($this->requireUserId($request), $ids);
    }

    public function destroy(Request $request, int $id): array
    {
        return $this->service->destroy($this->requireUserId($request), $id);
    }

    protected function requireUserId(Request $request): int
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new BusinessException('请先登录', 40301);
        }

        return $userId;
    }
}

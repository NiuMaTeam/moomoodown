<?php

namespace app\api\notification\controller;

use app\common\BasicController;
use support\Request;

class NotificationController extends BasicController
{
    /**
     * GET /api/notifications
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'nullable|integer|min:1',
            'page_size' => 'nullable|integer|min:1|max:50',
            'unread' => 'nullable|integer|in:0,1',
            'type' => 'nullable|string|max:32',
        ]);

        return $this->success($this->logic->list($request, $params));
    }

    /**
     * GET /api/notifications/unread-count
     */
    public function unreadCount(Request $request)
    {
        return $this->success($this->logic->unreadCount($request));
    }

    /**
     * POST /api/notifications/read
     * body: { ids?: number[], all?: 1 } 或 { id?: number }
     */
    public function markRead(Request $request)
    {
        $params = $this->validate($request, [
            'ids' => 'nullable|array',
            'ids.*' => 'integer|min:1',
            'id' => 'nullable|integer|min:1',
            'all' => 'nullable|integer|in:0,1',
        ]);

        return $this->success($this->logic->markRead($request, $params), '已标记为已读');
    }

    /**
     * DELETE /api/notifications/{id}
     */
    public function destroy(Request $request, int $id)
    {
        return $this->success($this->logic->destroy($request, $id), '已删除');
    }
}

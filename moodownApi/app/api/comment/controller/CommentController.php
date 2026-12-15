<?php

namespace app\api\comment\controller;

use app\common\BasicController;
use support\Request;

class CommentController extends BasicController
{
    /**
     * GET /api/resources/{id}/comments
     */
    public function index(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:50',
        ]);

        $result = $this->logic->listForResource($id, $params, $request);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * POST /api/resources/{id}/comments
     */
    public function store(Request $request, int $id)
    {
        $data = $this->validate($request, [
            'content' => 'required|string|max:2000',
            'parent_id' => 'nullable|integer|min:1',
            'chapter_id' => 'nullable|integer|min:1',
        ]);

        // @提及的用户 id 列表（最多 10 个，服务层会再做存在性与自我过滤）
        $mentions = $request->post('mentions');
        if (is_string($mentions)) {
            $mentions = json_decode($mentions, true) ?: explode(',', $mentions);
        }
        $data['mentions'] = is_array($mentions)
            ? array_values(array_filter(array_map('intval', $mentions), static fn ($v) => $v > 0))
            : [];

        return $this->success($this->logic->createComment($id, $data, $request), 'ok');
    }

    /**
     * POST /api/comments/{id}/like
     */
    public function like(Request $request, int $id)
    {
        return $this->success($this->logic->toggleLike($id, $request), 'ok');
    }
}

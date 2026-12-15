<?php

namespace app\api\resource\controller;

use app\common\BasicController;
use support\Request;

class ResourceController extends BasicController
{
    /**
     * GET /api/resources
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'primary_category_id' => 'nullable|integer|min:1',
            'featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|string|in:latest,oldest,featured,price_asc,price_desc',
        ]);

        $result = $this->logic->list(
            $params,
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 20)
        );

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * GET /api/resources/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id, $request));
    }

    /**
     * GET /api/resources/{id}/chapters
     */
    public function chapters(Request $request, int $id)
    {
        return $this->success($this->logic->chapters($id));
    }

    public function chapter(Request $request, int $id)
    {
        return $this->success($this->logic->chapter($id, $request));
    }

    /**
     * GET /api/resources/{id}/access
     */
    public function access(Request $request, int $id)
    {
        return $this->success($this->logic->access($id, $request));
    }

    /**
     * POST /api/resources/{id}/download-links
     */
    public function downloadLinks(Request $request, int $id)
    {
        $this->validate($request, [
            'access_password' => 'nullable|string|max:64',
        ]);
        return $this->success($this->logic->downloadLinks($id, $request), 'ok');
    }

    public function hiddenContent(Request $request, int $id, string $blockId)
    {
        return $this->success($this->logic->hiddenContent($id, $blockId, $request));
    }

    /**
     * POST /api/resources/{id}/view
     */
    public function view(Request $request, int $id)
    {
        $data = $this->validate($request, [
            'visitor_key' => 'nullable|string|max:64',
        ]);

        return $this->success($this->logic->recordView($id, $data, $request), 'ok');
    }

    /**
     * POST /api/resources/{id}/like
     */
    public function like(Request $request, int $id)
    {
        return $this->success($this->logic->toggleLike($id, $request), 'ok');
    }

    /**
     * POST /api/resources/{id}/favorite
     */
    public function favorite(Request $request, int $id)
    {
        return $this->success($this->logic->toggleFavorite($id, $request), 'ok');
    }

    /**
     * POST /api/resources/{id}/share
     */
    public function share(Request $request, int $id)
    {
        $data = $this->validate($request, [
            'channel' => 'nullable|string|in:link,poster_copy,poster_download,qrcode,share',
        ]);

        return $this->success($this->logic->recordShare($id, $data, $request), 'ok');
    }
}

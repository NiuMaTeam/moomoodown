<?php

namespace app\api\category\controller;

use app\common\BasicController;
use support\Request;

class CategoryController extends BasicController
{
    /**
     * GET /api/categories
     */
    public function index(Request $request)
    {
        return $this->success($this->logic->tree());
    }

    /**
     * GET /api/categories/{slug}
     */
    public function show(Request $request, string $slug)
    {
        return $this->success($this->logic->show($slug));
    }

    /**
     * GET /api/categories/{slug}/resources
     */
    public function resources(Request $request, string $slug)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'sort' => 'nullable|string|in:latest,oldest,created,featured,popular,likes,favorites,comments,rating,price_asc,price_desc',
        ]);

        $result = $this->logic->resources(
            $slug,
            $params,
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 20)
        );

        return $this->success($result);
    }
}

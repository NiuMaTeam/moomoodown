<?php

namespace app\api\tag\controller;

use app\common\BasicController;
use support\Request;

class TagController extends BasicController
{
    public function show(Request $request, string $slug)
    {
        return $this->success($this->logic->show($slug));
    }

    public function resources(Request $request, string $slug)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'sort' => 'nullable|string|in:latest,oldest,featured,price_asc,price_desc',
        ]);
        return $this->success($this->logic->resources(
            $slug,
            $params,
            (int)($params['page'] ?? 1),
            (int)($params['page_size'] ?? 20)
        ));
    }
}

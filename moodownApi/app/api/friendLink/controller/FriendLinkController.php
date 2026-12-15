<?php

namespace app\api\friendLink\controller;

use app\common\BasicController;
use app\common\model\FriendLink;
use support\Request;

class FriendLinkController extends BasicController
{
    public function index(Request $request)
    {
        $items = FriendLink::query()->with('logoFile:id,url,path')->where('status', 1)->orderBy('sort')->orderBy('id')->get()->map(fn($row) => [
            'id' => (int)$row->id, 'name' => (string)$row->name, 'url' => (string)$row->url,
            'description' => (string)($row->description ?? ''), 'logo_url' => (string)($row->logoFile?->url ?? ''),
            'target' => (string)($row->target ?: '_blank'), 'nofollow' => (bool)$row->nofollow,
        ])->values()->all();
        return $this->success(['items' => $items]);
    }
}

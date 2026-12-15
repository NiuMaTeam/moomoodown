<?php

namespace app\admin\friendLink\controller;

use app\common\BasicController;
use support\Request;

class FriendLinkController extends BasicController
{
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1', 'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100', 'status' => 'nullable|integer|in:0,1',
        ]);
        $result = $this->logic->items($params, (int)($params['page'] ?? 1), (int)($params['page_size'] ?? 20));
        return $this->paginated($result['items'], $result['pagination']['page'], $result['pagination']['page_size'], $result['pagination']['total']);
    }

    public function store(Request $request) { return $this->success($this->logic->create($this->payload($request)), '创建成功'); }
    public function update(Request $request, int $id) { return $this->success($this->logic->update($id, $this->payload($request, true)), '更新成功'); }
    public function updateStatus(Request $request, int $id)
    {
        $data = $this->validate($request, ['status' => 'required|integer|in:0,1']);
        return $this->success($this->logic->updateStatus($id, (int)$data['status']), '状态已更新');
    }
    public function destroy(Request $request, int $id) { $this->logic->destroy($id); return $this->success(null, '已删除'); }

    private function payload(Request $request, bool $update = false): array
    {
        return $this->validate($request, [
            'name' => ($update ? 'sometimes|' : '') . 'required|string|max:100',
            'url' => ($update ? 'sometimes|' : '') . 'required|string|max:500',
            'description' => 'nullable|string|max:255', 'logo_file_id' => 'nullable|integer|min:1',
            'target' => 'nullable|string|in:_self,_blank', 'nofollow' => 'nullable|integer|in:0,1',
            'status' => 'nullable|integer|in:0,1', 'sort' => 'nullable|integer|min:0|max:999999',
        ]);
    }
}

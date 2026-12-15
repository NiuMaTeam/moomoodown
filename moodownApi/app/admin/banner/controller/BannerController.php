<?php

namespace app\admin\banner\controller;

use app\common\BasicController;
use support\Request;

class BannerController extends BasicController
{
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'status' => 'nullable|integer|in:0,1',
            'position' => 'nullable|string|max:40',
        ]);
        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listBanners($params, $page, $pageSize);
        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    public function store(Request $request)
    {
        return $this->success($this->logic->create($this->payload($request)), '创建成功');
    }

    public function update(Request $request, int $id)
    {
        return $this->success($this->logic->update($id, $this->payload($request, true)), '更新成功');
    }

    public function updateStatus(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'status' => 'required|integer|in:0,1',
        ]);
        return $this->success($this->logic->updateStatus($id, (int)$params['status']), '状态已更新');
    }

    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);
        return $this->success(null, '已删除');
    }

    protected function payload(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'title' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:120',
            'subtitle' => 'nullable|string|max:255',
            'image_file_id' => ($isUpdate ? 'sometimes|' : '') . 'required|integer|min:1',
            'mobile_image_file_id' => 'nullable|integer|min:1',
            'position' => 'nullable|string|max:40',
            'position_value' => 'nullable|string|max:120',
            'target_type' => 'nullable|string|in:none,resource,article,category,external_url',
            'target_resource_id' => 'nullable|integer|min:1',
            'target_category_id' => 'nullable|integer|min:1',
            'target_url' => 'nullable|string|max:500',
            'open_target' => 'nullable|string|in:_self,_blank',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
        ];
        return $this->validate($request, $rules);
    }
}

<?php

namespace app\admin\homeSection\controller;

use app\common\BasicController;
use support\Request;

class HomeSectionController extends BasicController
{
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'status' => 'nullable|integer|in:0,1',
        ]);
        $status = isset($params['status']) && $params['status'] !== ''
            ? (int)$params['status']
            : null;
        return $this->success($this->logic->listSections($status));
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

    public function saveItems(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'items' => 'nullable|array',
            'items.*.item_type' => 'required|string|in:resource,article,category,banner,custom',
            'items.*.resource_id' => 'nullable|integer|min:1',
            'items.*.category_id' => 'nullable|integer|min:1',
            'items.*.banner_id' => 'nullable|integer|min:1',
            'items.*.title' => 'nullable|string|max:120',
            'items.*.description' => 'nullable|string|max:500',
            'items.*.image_file_id' => 'nullable|integer|min:1',
            'items.*.target_url' => 'nullable|string|max:500',
            'items.*.status' => 'nullable|integer|in:0,1',
            'items.*.sort' => 'nullable|integer|min:0',
        ]);
        return $this->success(
            $this->logic->saveItems($id, $params['items'] ?? []),
            '板块内容已保存'
        );
    }

    public function reorder(Request $request)
    {
        $params = $this->validate($request, [
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|min:1',
            'items.*.sort' => 'nullable|integer|min:0',
        ]);
        $this->logic->reorder($params['items']);
        return $this->success(null, '排序已更新');
    }

    protected function payload(Request $request, bool $isUpdate = false): array
    {
        return $this->validate($request, [
            'code' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:40',
            'title' => ($isUpdate ? 'sometimes|' : '') . 'required|string|max:120',
            'subtitle' => 'nullable|string|max:255',
            'section_type' => 'nullable|string|in:categories,resources,ranking,banner,custom',
            'data_source' => 'nullable|string|in:manual,latest,popular,sales,category',
            'category_id' => 'nullable|integer|min:1',
            'item_limit' => 'nullable|integer|min:1|max:100',
            'more_link' => 'nullable|string|max:500',
            'image_file_id' => 'nullable|integer|min:1',
            'color' => 'nullable|string|max:32',
            'config' => 'nullable|array',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
        ]);
    }
}

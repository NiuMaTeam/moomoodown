<?php

namespace app\admin\navigation\controller;

use app\common\BasicController;
use support\Request;

/**
 * 前台导航菜单管理
 */
class NavigationController extends BasicController
{
    /**
     * 按位置获取菜单树
     * GET /admin/navigations?location=header
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'location' => 'nullable|string|in:header,footer,mobile,user_center',
        ]);

        $location = (string)($params['location'] ?? 'header');

        return $this->success($this->logic->tree($location));
    }

    /**
     * 新增菜单项
     * POST /admin/navigations
     */
    public function store(Request $request)
    {
        $params = $this->validate($request, $this->itemRules(), [
            'title.required' => '请填写菜单名称',
            'location.required' => '请选择菜单位置',
        ]);

        return $this->success($this->logic->create($params), '创建成功');
    }

    /**
     * 更新菜单项
     * PUT /admin/navigations/{id}
     */
    public function update(Request $request, int $id)
    {
        $params = $this->validate($request, $this->itemRules(false));

        return $this->success($this->logic->update($id, $params), '更新成功');
    }

    /**
     * 删除菜单项（含子孙）
     * DELETE /admin/navigations/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);

        return $this->success(null, '删除成功');
    }

    /**
     * 拖拽排序
     * PUT /admin/navigations/reorder
     */
    public function reorder(Request $request)
    {
        $params = $this->validate($request, [
            'location' => 'required|string|in:header,footer,mobile,user_center',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|min:1',
            'items.*.parent_id' => 'nullable|integer|min:0',
            'items.*.sort' => 'nullable|integer|min:0',
        ], [
            'location.required' => '请选择菜单位置',
            'items.required' => '排序数据不能为空',
        ]);

        return $this->success($this->logic->reorder($params), '排序已保存');
    }

    /**
     * 从分类快捷添加
     * POST /admin/navigations/from-categories
     */
    public function fromCategories(Request $request)
    {
        $params = $this->validate($request, [
            'location' => 'required|string|in:header,footer,mobile,user_center',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'integer|min:1',
            'parent_id' => 'nullable|integer|min:1',
        ], [
            'location.required' => '请选择菜单位置',
            'category_ids.required' => '请选择分类',
        ]);

        $parentId = !empty($params['parent_id']) ? (int)$params['parent_id'] : null;
        $data = $this->logic->createFromCategories(
            (string)$params['location'],
            (array)$params['category_ids'],
            $parentId
        );

        return $this->success($data, '已添加分类菜单');
    }

    /**
     * 从其他位置复制菜单树
     * POST /admin/navigations/copy-from
     */
    public function copyFrom(Request $request)
    {
        $params = $this->validate($request, [
            'location' => 'required|string|in:header,footer,mobile,user_center',
            'source_location' => 'nullable|string|in:header,footer,mobile,user_center',
            'replace' => 'nullable|integer|in:0,1',
        ], [
            'location.required' => '请选择目标菜单位置',
        ]);

        $data = $this->logic->copyFrom(
            (string)$params['location'],
            (string)($params['source_location'] ?? 'header'),
            !array_key_exists('replace', $params) || (int)$params['replace'] === 1
        );

        return $this->success($data, '菜单已复制');
    }

    /**
     * @return array<string, string>
     */
    protected function itemRules(bool $creating = true): array
    {
        return [
            'location' => ($creating ? 'required' : 'nullable') . '|string|in:header,footer,mobile,user_center',
            'parent_id' => 'nullable|integer|min:0',
            'title' => ($creating ? 'required' : 'sometimes|required') . '|string|max:100',
            'icon_file_id' => 'nullable|integer|min:1',
            'icon_name' => 'nullable|string|max:100',
            'icon_color' => 'nullable|string|max:20',
            'badge_text' => 'nullable|string|max:12',
            'badge_color' => 'nullable|string|max:20',
            'badge_text_color' => 'nullable|string|max:20',
            'text_effect' => 'nullable|string|in:default,gradient,shine',
            'text_color' => 'nullable|string|max:20',
            'text_gradient_color' => 'nullable|string|max:20',
            'badge_effect' => 'nullable|string|in:solid,gradient,shine',
            'badge_gradient_color' => 'nullable|string|max:20',
            'target_type' => 'nullable|string|in:home,resource,article,category,url,none',
            'target_resource_id' => 'nullable|integer|min:1',
            'target_category_id' => 'nullable|integer|min:1',
            'target_url' => 'nullable|string|max:500',
            'open_target' => 'nullable|string|in:_self,_blank',
            'permission' => 'nullable|string|max:20',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
        ];
    }
}

<?php

namespace app\admin\system\controller;

use app\common\BasicController;
use support\Request;

/**
 * 系统配置管理
 * GET  /admin/settings/groups
 * GET  /admin/settings/{group}
 * PUT  /admin/settings/{group}
 */
class ConfigController extends BasicController
{
    public function storeGroup(Request $request) { return $this->success($this->logic->createGroup($this->groupPayload($request)), '创建成功'); }
    public function updateGroup(Request $request, int $id) { return $this->success($this->logic->updateGroup($id, $this->groupPayload($request, true)), '更新成功'); }
    public function destroyGroup(Request $request, int $id) { $this->logic->deleteGroup($id); return $this->success(null, '删除成功'); }
    public function items(Request $request) {
        $params = $this->validate($request, ['page'=>'nullable|integer|min:1','page_size'=>'nullable|integer|min:1|max:100','group'=>'nullable|string|max:50','keyword'=>'nullable|string|max:100','status'=>'nullable|integer|in:0,1']);
        $result = $this->logic->items($params);
        return $this->paginated($result['items'], $result['page'], $result['page_size'], $result['total']);
    }
    public function storeItem(Request $request) { return $this->success($this->logic->createItem($this->itemPayload($request)), '创建成功'); }
    public function updateItem(Request $request, int $id) { return $this->success($this->logic->updateItem($id, $this->itemPayload($request, true)), '更新成功'); }
    public function destroyItem(Request $request, int $id) { $this->logic->deleteItem($id); return $this->success(null, '删除成功'); }
    private function groupPayload(Request $request, bool $partial=false): array { return $this->validate($request, ['code'=>($partial?'sometimes|':'').'required|string|max:50','name'=>($partial?'sometimes|':'').'required|string|max:100','icon'=>'nullable|string|max:100','description'=>'nullable|string|max:500','status'=>'nullable|integer|in:0,1','sort'=>'nullable|integer|min:0|max:999999']); }
    private function itemPayload(Request $request, bool $partial=false): array { return $this->validate($request, ['group'=>($partial?'sometimes|':'').'required|string|max:50','key'=>($partial?'sometimes|':'').'required|string|max:100','value'=>'nullable','type'=>'nullable|string|in:string,integer,decimal,boolean,json,array','name'=>($partial?'sometimes|':'').'required|string|max:100','description'=>'nullable|string|max:500','options'=>'nullable|array','rules'=>'nullable|array','is_public'=>'nullable|integer|in:0,1','autoload'=>'nullable|integer|in:0,1','status'=>'nullable|integer|in:0,1','sort'=>'nullable|integer|min:0|max:999999']); }
    /**
     * 获取所有配置分组
     * GET /admin/settings/groups
     */
    public function groups(Request $request)
    {
        return $this->success($this->logic->groups());
    }

    /**
     * 获取指定分组的配置列表
     * GET /admin/settings/{group}
     */
    public function index(Request $request, string $group)
    {
        return $this->success([
            'group' => $group,
            'items' => $this->logic->listByGroup($group),
        ]);
    }

    /**
     * 批量保存指定分组的配置
     * PUT /admin/settings/{group}
     */
    public function update(Request $request, string $group)
    {
        $params = $this->validate($request, [
            'values' => 'required|array',
        ], [
            'values.required' => '配置值不能为空',
            'values.array'    => '配置值格式错误',
        ]);

        $adminId = $request->admin_id ?? ($request->adminUser['id'] ?? null);

        $items = $this->logic->saveGroup($group, $params['values'], $adminId);

        return $this->success([
            'group' => $group,
            'items' => $items,
        ], '保存成功');
    }
}

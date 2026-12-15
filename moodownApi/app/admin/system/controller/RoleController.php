<?php

namespace app\admin\system\controller;

use app\common\BasicController;
use app\common\exception\BusinessException;
use app\common\model\AdminCapability;
use app\common\model\AdminRole;
use app\common\model\User;
use support\Request;

class RoleController extends BasicController
{
    public function index()
    {
        $items = AdminRole::query()->with('capabilities:id,code')->withCount('users')->orderBy('sort')->get()->map(fn ($role) => [
            'id' => (int)$role->id, 'code' => $role->code, 'name' => $role->name,
            'description' => $role->description, 'status' => (int)$role->status,
            'sort' => (int)$role->sort, 'users_count' => (int)$role->users_count,
            'capability_ids' => $role->capabilities->pluck('id')->map(fn ($id) => (int)$id)->values()->all(),
            'capabilities' => $role->capabilities->pluck('code')->values()->all(),
        ])->all();
        return $this->success($items);
    }

    public function capabilities()
    {
        return $this->success(AdminCapability::query()->where('status', 1)->orderBy('group')->orderBy('sort')->get(['id','code','name','group','description'])->toArray());
    }

    public function store(Request $request)
    {
        $data = $this->validate($request, [
            'code' => 'required|string|max:64|regex:/^[a-z][a-z0-9_-]*$/', 'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500', 'status' => 'nullable|integer|in:0,1', 'sort' => 'nullable|integer|min:0|max:9999',
        ]);
        if (AdminRole::query()->where('code', $data['code'])->exists()) throw new BusinessException('角色代码已存在', 42201);
        $role = AdminRole::query()->create($data + ['description' => '', 'status' => 1, 'sort' => 100]);
        return $this->success($role, '角色已创建');
    }

    public function update(Request $request, int $id)
    {
        $role = AdminRole::query()->find($id);
        if (!$role) throw new BusinessException('角色不存在', 40401);
        $data = $this->validate($request, ['name' => 'required|string|max:100', 'description' => 'nullable|string|max:500', 'status' => 'nullable|integer|in:0,1', 'sort' => 'nullable|integer|min:0|max:9999']);
        if ($role->code === 'administrator') unset($data['status']);
        $role->fill($data)->save();
        return $this->success($role, '角色已更新');
    }

    public function saveCapabilities(Request $request, int $id)
    {
        $role = AdminRole::query()->find($id);
        if (!$role) throw new BusinessException('角色不存在', 40401);
        $data = $this->validate($request, ['capability_ids' => 'required|array', 'capability_ids.*' => 'integer|min:1']);
        $ids = AdminCapability::query()->whereIn('id', $data['capability_ids'])->where('status', 1)->pluck('id')->all();
        if ($role->code === 'administrator') $ids = AdminCapability::query()->where('status', 1)->pluck('id')->all();
        $accessId = AdminCapability::query()->where('code', 'admin.access')->value('id');
        if ($accessId && !in_array($accessId, $ids)) $ids[] = $accessId;
        $role->capabilities()->sync($ids);
        return $this->success(['capability_ids' => array_map('intval', $ids)], '权限已保存');
    }

    public function users(Request $request)
    {
        $params = $this->validate($request, ['keyword' => 'nullable|string|max:50']);
        $query = User::query()->with('adminRoles:id,code,name')->whereHas('adminRoles');
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $query->where(fn ($q) => $q->where('username', 'like', "%{$keyword}%")->orWhere('nickname', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%"));
        }
        $items = $query->orderBy('id')->limit(200)->get(['id','username','nickname','email','avatar_file_id','status'])->map(fn ($user) => [
            'id' => (int)$user->id, 'username' => $user->username, 'nickname' => $user->nickname, 'email' => $user->email,
            'avatar_file_id' => $user->avatar_file_id, 'status' => (int)$user->status,
            'role_ids' => $user->adminRoles->pluck('id')->map(fn ($id) => (int)$id)->values()->all(),
            'roles' => $user->adminRoles->map(fn ($role) => ['id' => (int)$role->id, 'code' => $role->code, 'name' => $role->name])->values()->all(),
        ])->all();
        return $this->success($items);
    }

    public function saveUserRoles(Request $request, int $id)
    {
        $user = User::query()->find($id);
        if (!$user) throw new BusinessException('用户不存在', 40401);
        $data = $this->validate($request, ['role_ids' => 'required|array|min:1', 'role_ids.*' => 'integer|min:1']);
        $roleIds = AdminRole::query()->whereIn('id', $data['role_ids'])->where('status', 1)->pluck('id')->all();
        if (!$roleIds) throw new BusinessException('至少保留一个有效后台角色', 42201);
        $administratorId = (int)AdminRole::query()->where('code', 'administrator')->value('id');
        $currentlyAdmin = $user->adminRoles()->where('admin_roles.id', $administratorId)->exists();
        if ($currentlyAdmin && !in_array($administratorId, $roleIds) && AdminRole::query()->find($administratorId)?->users()->count() <= 1) {
            throw new BusinessException('不能移除最后一名超级管理员', 42201);
        }
        $user->adminRoles()->sync($roleIds);
        return $this->success(['role_ids' => array_map('intval', $roleIds)], '用户角色已保存');
    }
}

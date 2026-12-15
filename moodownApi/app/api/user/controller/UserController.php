<?php

namespace app\api\user\controller;

use app\api\support\ApiPresenter;
use app\common\BasicController;
use support\Request;

class UserController extends BasicController
{
    public function publicProfile(Request $request, int $id)
    {
        $p = $this->validate($request, ['page'=>'integer|min:1','page_size'=>'integer|min:1|max:50']);
        return $this->success($this->logic->publicProfile($id, ApiPresenter::userId($request), (int)($p['page']??1), (int)($p['page_size']??12)));
    }
    public function toggleFollow(Request $request, int $id) { return $this->success($this->logic->toggleFollow(ApiPresenter::authId($request), $id)); }

    /**
     * GET /api/users/search?keyword=xx&limit=8
     * 评论区 @提及 候选用户
     */
    public function search(Request $request)
    {
        $p = $this->validate($request, [
            'keyword' => 'required|string|max:40',
            'limit' => 'nullable|integer|min:1|max:20',
        ]);
        $keyword = trim((string)($p['keyword'] ?? ''));
        if ($keyword === '') return $this->success([]);

        return $this->success($this->logic->search(
            $keyword,
            (int)($p['limit'] ?? 8)
        ));
    }
    /**
     * GET /api/user/overview
     */
    public function overview(Request $request)
    {
        return $this->success($this->logic->overview($request));
    }

    /**
     * GET /api/user/assets
     */
    public function assets(Request $request)
    {
        $params = $this->validate($request, [
            'type' => 'required|string|in:purchases,favorites,downloads,published,comments',
            'page' => 'nullable|integer|min:1',
            'page_size' => 'nullable|integer|min:1|max:50',
        ]);

        return $this->success($this->logic->assets($request, $params));
    }

    public function orders(Request $request)
    {
        $params = $this->validate($request, [
            'status' => 'nullable|string|in:all,pending_payment,paid,completed,refunding',
            'page' => 'nullable|integer|min:1',
            'page_size' => 'nullable|integer|min:1|max:50',
        ]);
        return $this->success($this->logic->orders($request, $params));
    }

    /**
     * PUT /api/user/profile
     */
    public function updateProfile(Request $request)
    {
        $params = $this->validate($request, [
            'nickname' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:200',
            'gender' => 'nullable|integer|in:0,1,2',
            'birthday' => 'nullable|date|before:tomorrow',
            'avatar_file_id' => 'nullable|integer|min:1',
            'profile_banner_file_id' => 'nullable|integer|min:1',
        ], [
            'nickname.max' => '用户名最多 20 个字符',
            'bio.max' => '简介最多 200 个字符',
            'gender.in' => '性别参数不正确',
            'birthday.date' => '生日格式不正确',
            'birthday.before' => '生日不能是未来日期',
            'avatar_file_id.integer' => '头像文件无效',
            'profile_banner_file_id.integer' => '个人横幅文件无效',
        ]);

        return $this->success($this->logic->updateProfile($request, $params), '资料已更新');
    }

    public function verification(Request $request) { return $this->success($this->logic->verification($request)); }
    public function applyVerification(Request $request)
    {
        $params = $this->validate($request, [
            'verification_type_id'=>'required|integer|min:1', 'real_name'=>'required|string|max:80',
            'contact'=>'required|string|max:120', 'statement'=>'required|string|max:1000',
        ]);
        return $this->success($this->logic->applyVerification($request, $params), '认证申请已提交');
    }
    public function cancelVerification(Request $request) { $this->logic->cancelVerification($request); return $this->success(null, '认证已取消'); }
}

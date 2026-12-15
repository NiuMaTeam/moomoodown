<?php

namespace app\admin\upload\controller;

use app\admin\auth\support\AdminAuth;
use app\common\BasicController;
use app\common\exception\BusinessException;
use support\Request;

class UploadController extends BasicController
{
    /**
     * 获取七牛直传 token
     * POST /admin/uploads/token
     */
    public function token(Request $request)
    {
        $params = $this->validate($request, [
            'ext' => 'nullable|string|max:20',
            'subdir' => 'nullable|string|max:50',
        ]);

        $data = $this->logic->token(
            $params['subdir'] ?? null,
            $params['ext'] ?? 'bin'
        );

        return $this->success($data);
    }

    /**
     * 服务端表单上传（multipart）
     * POST /admin/uploads
     */
    public function upload(Request $request)
    {
        $file = $request->file('file');
        if (!$file) {
            throw new BusinessException('请选择上传文件', 40015);
        }

        $params = $this->validate($request, [
            'subdir' => 'nullable|string|max:50',
        ]);

        $data = $this->logic->upload(
            $file,
            $params['subdir'] ?? null,
            AdminAuth::id($request)
        );

        return $this->success($data, '上传成功');
    }

    /**
     * 前端直传完成后回调落库
     * POST /admin/uploads/complete
     */
    public function complete(Request $request)
    {
        $params = $this->validate($request, [
            'key' => 'required|string|max:1000',
            'hash' => 'nullable|string|max:128',
            'original_name' => 'nullable|string|max:255',
            'mime_type' => 'nullable|string|max:191',
            'file_size' => 'nullable|integer|min:0',
            'width' => 'nullable|integer|min:0',
            'height' => 'nullable|integer|min:0',
        ], [
            'key.required' => '文件 key 不能为空',
        ]);

        $data = $this->logic->complete($params, AdminAuth::id($request));

        return $this->success($data, '保存成功');
    }
}

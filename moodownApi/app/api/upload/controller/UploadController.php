<?php

namespace app\api\upload\controller;

use app\api\support\ApiPresenter;
use app\common\BasicController;
use app\common\exception\BusinessException;
use support\Request;

class UploadController extends BasicController
{
    /**
     * POST /api/uploads
     * multipart: file, subdir?=avatar
     */
    public function upload(Request $request)
    {
        $userId = ApiPresenter::userId($request);
        if (!$userId) {
            throw new BusinessException('请先登录', 40301);
        }

        $file = $request->file('file');
        if (!$file) {
            throw new BusinessException('请选择上传文件', 40015);
        }

        $params = $this->validate($request, [
            'subdir' => 'nullable|string|max:32',
        ]);

        $data = $this->logic->uploadImage(
            $file,
            $userId,
            $params['subdir'] ?? 'avatar'
        );

        return $this->success($data, '上传成功');
    }
}

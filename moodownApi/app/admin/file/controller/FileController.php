<?php

namespace app\admin\file\controller;

use app\admin\auth\support\AdminAuth;
use app\common\BasicController;
use app\common\exception\BusinessException;
use support\Request;

/**
 * 后台文件管理
 */
class FileController extends BasicController
{
    /**
     * 文件列表
     * GET /admin/files
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'file_type' => 'nullable|string|in:image,archive,document,video,audio,other',
            'status' => 'nullable|integer|in:0,1,2,3',
            'disk' => 'nullable|string|max:30',
            'extension' => 'nullable|string|max:20',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => 'nullable|date_format:Y-m-d',
        ]);

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listFiles($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * 文件详情
     * GET /admin/files/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * 上传文件（multipart）
     * POST /admin/files/upload
     */
    public function upload(Request $request)
    {
        $file = $request->file('file');
        if (!$file) {
            throw new BusinessException('请选择上传文件', 40015);
        }

        $params = $this->validate($request, [
            'subdir' => 'nullable|string|max:50',
            'disk' => 'nullable|string|in:auto,qiniu,baidu_pan',
        ]);

        $data = $this->logic->upload(
            $file,
            $params['subdir'] ?? null,
            AdminAuth::id($request),
            $params['disk'] ?? null
        );

        return $this->success($data, '上传成功');
    }

    /**
     * 删除文件（软删除）
     * DELETE /admin/files/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);
        return $this->success(null, '已删除');
    }

    /**
     * 签发临时下载地址
     * POST /admin/files/{id}/download-url
     */
    public function downloadUrl(Request $request, int $id)
    {
        return $this->success($this->logic->downloadUrl($id));
    }
}

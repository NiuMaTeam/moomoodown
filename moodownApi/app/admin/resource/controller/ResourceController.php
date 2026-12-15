<?php

namespace app\admin\resource\controller;

use app\common\BasicController;
use support\Request;

/**
 * 后台资源管理
 */
class ResourceController extends BasicController
{
    /**
     * 资源列表
     * GET /admin/resources
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'status' => 'nullable|integer|in:0,1,2,3,4',
            'status_in' => 'nullable|string|max:50',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'primary_category_id' => 'nullable|integer|min:1',
            'source' => 'nullable|string|in:admin,user,all',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => 'nullable|date_format:Y-m-d',
        ]);

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listResources($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * 资源详情
     * GET /admin/resources/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * 发布资源（草稿 / 直接发布；status=1 会强制为已发布）
     * POST /admin/resources
     */
    public function store(Request $request)
    {
        $params = $this->resourcePayload($request);
        $data = $this->logic->publish($params);
        $status = (int)($data['status'] ?? 0);
        $message = $status === 2 ? '发布成功' : '草稿已保存';

        return $this->success($data, $message);
    }

    /**
     * 更新资源
     * PUT /admin/resources/{id}
     */
    public function update(Request $request, int $id)
    {
        $params = $this->resourcePayload($request);
        $data = $this->logic->update($id, $params);
        $status = (int)($data['status'] ?? 0);
        $message = $status === 2 ? '已更新并发布' : '草稿已保存';

        return $this->success($data, $message);
    }

    /**
     * 使用临时上传的 ZIP 补充或重建资源目录，不修改已有网盘文件。
     * POST /admin/resources/{id}/file-tree/rebuild
     */
    public function rebuildFileTree(Request $request, int $id)
    {
        $file = $request->file('file');
        if (!$file) {
            throw new \app\common\exception\BusinessException('请选择用于解析目录的 ZIP 文件', 40015);
        }

        return $this->success(
            $this->logic->rebuildFileTree($id, $file),
            '文件目录已更新'
        );
    }

    /**
     * 删除资源（软删）
     * DELETE /admin/resources/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->destroy($id);

        return $this->success(null, '已删除');
    }

    /**
     * 审核通过
     * POST /admin/resources/{id}/approve
     */
    public function approve(Request $request, int $id)
    {
        return $this->success($this->logic->approve($id), '审核通过');
    }

    /**
     * 审核拒绝
     * POST /admin/resources/{id}/reject
     */
    public function reject(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => '请填写拒绝原因',
        ]);

        return $this->success(
            $this->logic->reject($id, (string)$params['reason']),
            '已拒绝'
        );
    }

    /**
     * 下架
     * POST /admin/resources/{id}/offline
     */
    public function offline(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'reason' => 'nullable|string|max:500',
        ]);

        return $this->success(
            $this->logic->offline($id, $params['reason'] ?? null),
            '已下架'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resourcePayload(Request $request): array
    {
        return $this->validate($request, [
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:120',
            'summary' => 'nullable|string|max:2000',
            'tag_names' => 'nullable|array|max:20',
            'tag_names.*' => 'string|max:50',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'detail_template' => 'nullable|string|in:marketplace,gallery,serial,article',
            'reader_mode' => 'nullable|string|in:novel,comic,video',
            'content_mode' => 'nullable|string|in:chapters,episodes',
            'primary_category_id' => 'required|integer|min:1',
            'cover_file_id' => 'nullable|integer|min:1',
            'banner_file_id' => 'nullable|integer|min:1',
            'gallery_file_ids' => 'nullable|array|max:30',
            'gallery_file_ids.*' => 'integer|min:1',
            'package_file_id' => 'nullable|integer|min:1',
            'download_links' => 'nullable|array|max:20',
            'download_links.*.provider' => 'nullable|string|in:baidu,quark,aliyun,lanzou,onedrive,custom',
            'download_links.*.name' => 'nullable|string|max:100',
            'download_links.*.url' => 'nullable|string|max:1000',
            'download_links.*.access_code' => 'nullable|string|max:64',
            'download_links.*.decompression_password' => 'nullable|string|max:64',
            'download_links.*.sort' => 'nullable|integer|min:0|max:999999',
            'download_links.*.status' => 'nullable|integer|in:0,1',
            'download_links.*.expired_at' => 'nullable|date_format:Y-m-d H:i:s',
            'content' => 'nullable|array',
            'content.editor_type' => 'nullable|string|in:html,markdown,json',
            'content.content' => 'nullable|string',
            'content.content_blocks' => 'nullable|array|max:20',
            'content.content_blocks.*.id' => 'required|string|max:80',
            'content.content_blocks.*.type' => 'required|string|in:public,hidden',
            'content.content_blocks.*.title' => 'nullable|string|max:100',
            'content.content_blocks.*.access_type' => 'nullable|string|in:free,purchase,member',
            'content.content_blocks.*.content' => 'nullable|string',
            'content.installation' => 'nullable|string',
            'content.usage_instructions' => 'nullable|string',
            'content.system_requirements' => 'nullable|string',
            'content.changelog' => 'nullable|string',
            'content.purchase_notice' => 'nullable|string',
            'content.download_notice' => 'nullable|string',
            'access_type' => 'nullable|string|in:free,paid,member,password',
            'access_password' => 'nullable|string|max:64',
            'price' => 'nullable|numeric|min:0',
            'points_price' => 'nullable|integer|min:0',
            'allow_comment' => 'nullable|integer|in:0,1',
            'allow_download' => 'nullable|integer|in:0,1',
            'allow_preview' => 'nullable|integer|in:0,1',
            'is_featured' => 'nullable|integer|in:0,1',
            'is_top' => 'nullable|integer|in:0,1',
            'is_original' => 'nullable|integer|in:0,1',
            'author_name' => 'nullable|string|max:100',
            'version_name' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
            'platform' => 'nullable|string|max:100',
            'runtime_environment' => 'nullable|string|max:255',
            'sort' => 'nullable|integer|min:0|max:999999',
            'seo_title' => 'nullable|string|max:255',
            'seo_keywords' => 'nullable|string|max:500',
            'seo_description' => 'nullable|string|max:1000',
            // 后台仅使用 0/2；1 会在 Service 中强制转为 2
            'status' => 'nullable|integer|in:0,1,2',
            'extra_data' => 'nullable|array',
            'serial' => 'nullable|array',
            'serial.serial_type' => 'nullable|string|in:novel,comic,anime',
            'serial.serial_status' => 'nullable|string|in:ongoing,completed,paused',
            'serial.author' => 'nullable|string|max:100',
            'serial.artist' => 'nullable|string|max:100',
            'serial.director' => 'nullable|string|max:100',
            'serial.studio' => 'nullable|string|max:100',
            'serial.region' => 'nullable|string|max:100',
            'serial.language' => 'nullable|string|max:50',
            'serial.age_rating' => 'nullable|string|max:50',
            'serial.release_year' => 'nullable|integer|min:1900|max:2100',
        ], [
            'title.required' => '请填写标题',
            'primary_category_id.required' => '请选择分类',
        ]);
    }
}

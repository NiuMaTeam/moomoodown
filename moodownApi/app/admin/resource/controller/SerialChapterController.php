<?php

namespace app\admin\resource\controller;

use app\common\BasicController;
use support\Request;

/**
 * 连载章节：目录导入为主，手动补章为辅
 */
class SerialChapterController extends BasicController
{
    /**
     * GET /admin/resources/{id}/chapters
     */
    public function index(Request $request, int $id)
    {
        return $this->success($this->logic->overview($id));
    }

    /**
     * POST /admin/resources/{id}/chapters/import
     */
    public function import(Request $request, int $id)
    {
        $data = $this->logic->importFromPackage($id);
        $imported = (int)($data['imported'] ?? 0);
        $skipped = (int)($data['skipped'] ?? 0);
        $message = $imported > 0
            ? "已导入 {$imported} 章" . ($skipped > 0 ? "，跳过已存在 {$skipped} 章" : '')
            : ($skipped > 0 ? '没有新章节（均已导入过）' : '未导入任何章节');

        return $this->success($data, $message);
    }

    /**
     * POST /admin/resources/{id}/chapters
     */
    public function store(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:2000',
            'chapter_no' => 'nullable|numeric|min:0',
            'access_type' => 'nullable|string|in:free,paid,member',
            'price' => 'nullable|numeric|min:0',
            'points_price' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,2',
            'is_preview' => 'nullable|integer|in:0,1',
            'content' => 'nullable|string',
            'editor_type' => 'nullable|string|in:html,markdown,text',
        ], [
            'title.required' => '请填写章节标题',
        ]);

        return $this->success($this->logic->createManual($id, $params), '章节已添加');
    }

    /**
     * DELETE /admin/resources/{id}/chapters/{chapterId}
     */
    public function batchAccess(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'free_count' => 'required|integer|min:0',
            'access_type' => 'required|string|in:paid,member',
            'price' => 'nullable|numeric|min:0',
            'points_price' => 'nullable|integer|min:0',
        ]);
        return $this->success($this->logic->batchAccess($id, $params), '章节收费规则已更新');
    }

    public function destroy(Request $request, int $id, int $chapterId)
    {
        $this->logic->destroy($id, $chapterId);
        return $this->success(null, '章节已删除');
    }
}

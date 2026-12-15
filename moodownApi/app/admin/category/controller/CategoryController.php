<?php

namespace app\admin\category\controller;

use app\admin\category\service\CategoryService;
use app\common\BasicController;
use support\Request;

/**
 * 后台分类管理
 */
class CategoryController extends BasicController
{
    /**
     * 分类列表
     * GET /admin/categories
     */
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            'page' => 'integer|min:1',
            'page_size' => 'integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'name' => 'nullable|string|max:100',
            'status' => 'nullable|integer|in:0,1',
            'template' => 'nullable|string|max:100',
            'list_template' => 'nullable|string|max:100',
            'detail_template' => 'nullable|string|max:100',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'parent_id' => 'nullable|integer|min:0',
            'is_navigation' => 'nullable|integer|in:0,1',
            'is_featured' => 'nullable|integer|in:0,1',
        ]);

        // 名称：兼容 keyword / name
        if (empty($params['keyword']) && !empty($params['name'])) {
            $params['keyword'] = $params['name'];
        }

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);
        $result = $this->logic->listCategories($params, $page, $pageSize);

        return $this->paginated(
            $result['items'],
            $result['pagination']['page'],
            $result['pagination']['page_size'],
            $result['pagination']['total']
        );
    }

    /**
     * 分类树
     * GET /admin/categories/tree
     */
    public function tree(Request $request)
    {
        $params = $this->validate($request, [
            'status' => 'nullable|integer|in:0,1',
        ]);

        $status = array_key_exists('status', $params) && $params['status'] !== null && $params['status'] !== ''
            ? (int)$params['status']
            : null;

        return $this->success([
            'items' => $this->logic->tree($status),
            'content_types' => CategoryService::CONTENT_TYPES,
        ]);
    }

    /**
     * 分类详情
     * GET /admin/categories/{id}
     */
    public function show(Request $request, int $id)
    {
        return $this->success($this->logic->detail($id));
    }

    /**
     * 创建分类
     * POST /admin/categories
     */
    public function store(Request $request)
    {
        $params = $this->validate($request, [
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'parent_id' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'icon_file_id' => 'nullable|integer|min:1',
            'cover_file_id' => 'nullable|integer|min:1',
            'banner_file_id' => 'nullable|integer|min:1',
            'theme_color' => 'nullable|string|max:30',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'status' => 'nullable|integer|in:0,1',
            'is_navigation' => 'nullable|integer|in:0,1',
            'is_featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
            'seo_title' => 'nullable|string|max:255',
            'seo_keywords' => 'nullable|string|max:500',
            'seo_description' => 'nullable|string|max:1000',
        ], [
            'name.required' => '分类名称不能为空',
        ]);

        $data = $this->logic->createCategory($params);

        return $this->success($data, '创建成功');
    }

    /**
     * 更新分类
     * PUT /admin/categories/{id}
     */
    public function update(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'name' => 'sometimes|required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'parent_id' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'icon_file_id' => 'nullable|integer|min:1',
            'cover_file_id' => 'nullable|integer|min:1',
            'banner_file_id' => 'nullable|integer|min:1',
            'theme_color' => 'nullable|string|max:30',
            'content_type' => 'nullable|string|in:marketplace,gallery,serial,article,forum',
            'status' => 'nullable|integer|in:0,1',
            'is_navigation' => 'nullable|integer|in:0,1',
            'is_featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0|max:999999',
            'seo_title' => 'nullable|string|max:255',
            'seo_keywords' => 'nullable|string|max:500',
            'seo_description' => 'nullable|string|max:1000',
        ]);

        $data = $this->logic->updateCategory($id, $params);

        return $this->success($data, '更新成功');
    }

    /**
     * 删除分类（软删除）
     * DELETE /admin/categories/{id}
     */
    public function destroy(Request $request, int $id)
    {
        $this->logic->deleteCategory($id);
        return $this->success(null, '删除成功');
    }

    /**
     * 获取分类页配置
     * GET /admin/categories/{id}/page-config
     */
    public function pageConfig(Request $request, int $id)
    {
        return $this->success($this->logic->getPageConfig($id));
    }

    /**
     * 保存分类页配置（模板 / 加载 / 投稿等）
     * PUT /admin/categories/{id}/page-config
     */
    public function savePageConfig(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'list_template' => 'nullable|string|max:100',
            'detail_template' => 'nullable|string|max:100',
            'reader_mode' => 'nullable|string|in:novel,comic,video',
            'content_mode' => 'nullable|string|in:chapters,episodes',
            'load_mode' => 'nullable|string|in:pagination,infinite,load_more,load-more',
            'page_size' => 'nullable|integer|min:5|max:100',
            'show_count' => 'nullable|integer|in:0,1',
            'allow_submit' => 'nullable|integer|in:0,1',
            'menu_icon' => 'nullable|string|max:100',
            'search_enabled' => 'nullable|integer|in:0,1',
            'search_placeholder' => 'nullable|string|max:100',
            'search_fields' => 'nullable|array',
            'search_fields.*' => 'string|in:title,subtitle,summary,author,tags',
            'search_sorts' => 'nullable|array',
            'search_sorts.*' => 'string|in:latest,oldest,featured,price_asc,price_desc',
            'search_default_sort' => 'nullable|string|in:latest,oldest,featured,price_asc,price_desc',
            'search_include_children' => 'nullable|integer|in:0,1',
            // 详情模板编辑器布局（可选，不传则保留原值）
            'main_widgets' => 'nullable|array',
            'sidebar_widgets' => 'nullable|array',
            'mainWidgets' => 'nullable|array',
            'sidebarWidgets' => 'nullable|array',
        ]);

        $data = $this->logic->savePageConfig($id, $params);

        return $this->success($data, '页配置已保存');
    }
}

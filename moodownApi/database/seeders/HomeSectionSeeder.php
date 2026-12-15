<?php

namespace database\seeders;

use app\common\model\Banner;
use app\common\model\Category;
use app\common\model\File;
use app\common\model\HomeSection;
use app\common\model\HomeSectionItem;
use support\Db;

/**
 * 首页运营种子：
 * - Banner：轮播图（图片走 mo_files 附件）
 * - HomeSection：轮播下方四个分类资源列表
 */
class HomeSectionSeeder
{
    public function run(): void
    {
        Db::transaction(function () {
            $this->cleanupWrongSeed();
            $this->seedBanners();
            $this->seedListSections();
        });
    }

    protected function cleanupWrongSeed(): void
    {
        $old = HomeSection::query()->whereIn('code', ['home_feature_grid', 'home_latest'])->get();
        foreach ($old as $section) {
            HomeSectionItem::query()->where('section_id', $section->id)->delete();
            $section->delete();
        }
    }

    protected function seedBanners(): void
    {
        $slides = [
            [
                'title' => '本周精品游戏资源合集',
                'target_url' => '/category/games',
                'image' => 'https://images.unsplash.com/photo-1511512578047-dfb367046420?auto=format&fit=crop&w=1800&q=85',
                'sort' => 30,
            ],
            [
                'title' => '高质量源码与项目模板',
                'target_url' => '/category/code',
                'image' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=1800&q=85',
                'sort' => 20,
            ],
            [
                'title' => '让创作更高效的设计素材',
                'target_url' => '/category/assets',
                'image' => 'https://images.unsplash.com/photo-1558655146-9f40138edfeb?auto=format&fit=crop&w=1800&q=85',
                'sort' => 10,
            ],
        ];

        foreach ($slides as $index => $slide) {
            $codeKey = 'home_carousel_' . ($index + 1);
            $file = $this->ensureRemoteImageFile(
                $slide['image'],
                $slide['title'] . '.jpg',
                ['seed' => 'home_carousel', 'key' => $codeKey]
            );

            /** @var Banner|null $banner */
            $banner = Banner::query()
                ->where('position', 'home')
                ->where('title', $slide['title'])
                ->first();

            if (!$banner) {
                $banner = new Banner();
            }

            $banner->fill([
                'title' => $slide['title'],
                'subtitle' => '',
                'image_file_id' => $file->id,
                'mobile_image_file_id' => null,
                'position' => 'home',
                'position_value' => 'carousel',
                'target_type' => 'external_url',
                'target_resource_id' => null,
                'target_category_id' => null,
                'target_url' => $slide['target_url'],
                'open_target' => '_self',
                'status' => 1,
                'sort' => $slide['sort'],
                'started_at' => null,
                'ended_at' => null,
                'created_by' => $banner->created_by ?: 1,
            ]);
            $banner->save();
        }
    }

    protected function seedListSections(): void
    {
        // 与前台 HomeFeatureGrid 四个入口对应的「分类资源列表」
        $lists = [
            [
                'code' => 'home_list_games',
                'title' => '游戏殿堂',
                'subtitle' => '精品游戏资源等你发现',
                'slug' => 'games',
                'more_link' => '/category/games',
                'color' => '#4d7ff0',
                'sort' => 40,
                'item_limit' => 10,
            ],
            [
                'code' => 'home_list_code',
                'title' => '源码中心',
                'subtitle' => '优质源码与项目模板',
                'slug' => 'code',
                'more_link' => '/category/code',
                'color' => '#17b3a4',
                'sort' => 30,
                'item_limit' => 10,
            ],
            [
                'code' => 'home_list_wallpapers',
                'title' => '高清壁纸',
                'subtitle' => '桌面与手机高清壁纸',
                'slug' => 'wallpapers',
                'more_link' => '/category/wallpapers',
                'color' => '#3d83ed',
                'sort' => 20,
                'item_limit' => 10,
            ],
            [
                'code' => 'home_list_apps',
                'title' => '应用工具',
                'subtitle' => '实用应用提升效率',
                'slug' => 'apps',
                'more_link' => '/category/apps',
                'color' => '#e5a900',
                'sort' => 10,
                'item_limit' => 10,
            ],
        ];

        foreach ($lists as $row) {
            $categoryId = $this->resolveCategoryId($row['slug'], $row['title']);
            $decorFile = $this->ensureLocalDecorImage();

            /** @var HomeSection $section */
            $section = HomeSection::query()->firstOrNew(['code' => $row['code']]);
            $existingConfig = is_array($section->config) ? $section->config : [];
            $section->fill([
                'title' => $row['title'],
                'subtitle' => $row['subtitle'],
                'section_type' => 'resources',
                'data_source' => 'category',
                'category_id' => $categoryId,
                'item_limit' => $row['item_limit'],
                'more_link' => $row['more_link'],
                'config' => array_merge($existingConfig, [
                    'layout' => 'feature_card',
                    'columns' => 1,
                    'category_slug' => $row['slug'],
                    'color' => $row['color'],
                    // 右下角装饰图（前台 HomeFeatureGrid 卡片素材）
                    'image_file_id' => (int)$decorFile->id,
                    'source' => 'frontend_HomeFeatureGrid',
                ]),
                'status' => 1,
                'sort' => $row['sort'],
            ]);
            $section->save();
        }
    }

    /**
     * 复制前台 game-char.png 为本地附件，供四个板块右下角使用
     */
    protected function ensureLocalDecorImage(): File
    {
        $source = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'moodown' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'game-char.png';
        // seed 脚本在 moodownApi/database/seeders，上两级是 moodownApi，再上一级是 moodown 工作区
        if (!is_file($source)) {
            $source = 'D:\\moodown\\moodown\\assets\\game-char.png';
        }

        $relPath = 'uploads/seed/game-char.png';
        $publicDir = base_path() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'seed';
        $dest = $publicDir . DIRECTORY_SEPARATOR . 'game-char.png';

        if (!is_dir($publicDir)) {
            mkdir($publicDir, 0775, true);
        }
        if (is_file($source) && (!is_file($dest) || filesize($dest) !== filesize($source))) {
            copy($source, $dest);
        }

        $url = '/uploads/seed/game-char.png';
        /** @var File|null $existing */
        $existing = File::query()
            ->where('disk', 'local')
            ->where('path', $relPath)
            ->first();
        if ($existing) {
            if ((string)$existing->url !== $url) {
                $existing->url = $url;
                $existing->save();
            }
            return $existing;
        }

        $size = is_file($dest) ? (int)filesize($dest) : 0;
        $hash = is_file($dest) ? hash_file('sha1', $dest) : sha1($relPath);

        return File::query()->create([
            'file_no' => 'F' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3))),
            'user_id' => null,
            'admin_id' => 1,
            'disk' => 'local',
            'file_type' => 'image',
            'original_name' => 'game-char.png',
            'file_name' => 'game-char.png',
            'extension' => 'png',
            'mime_type' => 'image/png',
            'path' => $relPath,
            'url' => $url,
            'file_size' => $size,
            'file_hash' => $hash,
            'hash_type' => 'sha1',
            'width' => null,
            'height' => null,
            'duration' => null,
            'visibility' => 'public',
            'status' => 1,
            'reference_count' => 4,
            'metadata' => ['seed' => true, 'role' => 'home_section_decor'],
        ]);
    }

    protected function resolveCategoryId(string $slug, string $titleHint): ?int
    {
        $bySlug = Category::query()->where('slug', $slug)->value('id');
        if ($bySlug) {
            return (int)$bySlug;
        }

        // 兼容已有数据：如 slug=games-1957、name=游戏
        $hint = mb_substr($titleHint, 0, 2);
        $byName = Category::query()
            ->where('name', 'like', '%' . addcslashes($hint, '%_\\') . '%')
            ->orderBy('id')
            ->value('id');

        return $byName ? (int)$byName : null;
    }

    /**
     * 把外链图登记为附件记录（seed 用，后续可在后台替换为实际上传文件）
     */
    protected function ensureRemoteImageFile(string $url, string $originalName, array $meta = []): File
    {
        /** @var File|null $existing */
        $existing = File::query()
            ->where('url', $url)
            ->where('disk', 'remote')
            ->first();
        if ($existing) {
            return $existing;
        }

        return File::query()->create([
            'file_no' => 'F' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3))),
            'user_id' => null,
            'admin_id' => 1,
            'disk' => 'remote',
            'file_type' => 'image',
            'original_name' => $originalName,
            'file_name' => $originalName,
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'path' => $url,
            'url' => $url,
            'file_size' => 0,
            'file_hash' => sha1($url),
            'hash_type' => 'sha1',
            'width' => null,
            'height' => null,
            'duration' => null,
            'visibility' => 'public',
            'status' => 1,
            'reference_count' => 1,
            'metadata' => array_merge(['seed' => true], $meta),
        ]);
    }
}

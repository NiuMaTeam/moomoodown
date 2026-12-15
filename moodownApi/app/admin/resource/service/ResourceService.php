<?php

namespace app\admin\resource\service;

use app\admin\auth\support\AdminAuth;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Category;
use app\common\model\CategoryDisplayConfig;
use app\common\model\File;
use app\common\model\Resource;
use app\common\model\ResourceAuditLog;
use app\common\model\ResourceCategory;
use app\common\model\ResourceContent;
use app\common\model\ResourceDownloadLink;
use app\common\model\ResourceFileDirectory;
use app\common\model\ResourceFileRelation;
use app\common\model\ResourceImage;
use app\common\model\ResourceStatistic;
use app\common\model\ResourceVersion;
use app\common\model\Serial;
use app\common\model\Tag;
use app\common\service\ConfigService;
use app\common\service\FileService;
use app\common\service\ArchiveDirectoryParser;
use support\Db;
use Webman\Http\UploadFile;
use Webman\RedisQueue\Client as RedisQueue;

class ResourceService extends BasicService
{
    protected ?string $modelClass = Resource::class;

    private const CONTENT_TYPES = ['marketplace', 'gallery', 'serial', 'article', 'forum'];
    private const DETAIL_TEMPLATES = ['marketplace', 'gallery', 'serial', 'article'];
    private const ACCESS_TYPES = ['free', 'paid', 'member', 'password'];
    private const ARCHIVE_EXT = ['zip', 'rar', '7z', 'tar', 'gz', 'iso'];
    private const SERIAL_TYPES = ['novel', 'comic', 'anime'];
    private const SERIAL_STATUS = ['ongoing', 'completed', 'paused'];
    private const DOWNLOAD_PROVIDERS = ['baidu', 'quark', 'aliyun', 'lanzou', 'onedrive', 'custom'];

    public function __construct(
        protected ConfigService $configService = new ConfigService()
    ) {
    }

    public function isUserSubmitOpen(): bool
    {
        return $this->configService->getBool('resource.allow_user_submit', false);
    }

    /**
     * 用本地临时 ZIP 重建目录。已有文件关系和百度网盘分享均保持不变。
     *
     * @return array{created:int,file_count:int,dir_count:int,total_size:int,max_depth:int}
     */
    public function rebuildFileTree(int $resourceId, UploadFile $file): array
    {
        $resource = Resource::query()->find($resourceId);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40401);
        }
        if ((string)$resource->content_type !== 'marketplace') {
            throw new BusinessException('只有商城资源支持补充文件目录', 42240);
        }

        $extension = strtolower((string)($file->getUploadExtension() ?: pathinfo($file->getUploadName(), PATHINFO_EXTENSION)));
        if ($extension !== 'zip') {
            throw new BusinessException('目录补充目前仅支持 ZIP 文件', 42241);
        }
        if (!$file->isValid()) {
            throw new BusinessException('上传文件无效，请重新选择', 40016);
        }

        /** @var ResourceFileRelation|null $relation */
        $relation = ResourceFileRelation::query()
            ->where('resource_id', $resourceId)
            ->where('is_primary', 1)
            ->orderByDesc('id')
            ->first();
        $parsed = (new ArchiveDirectoryParser())->parse($file->getRealPath(), $extension);
        $entries = is_array($parsed['entries'] ?? null) ? $parsed['entries'] : [];
        if ($entries === []) {
            throw new BusinessException((string)($parsed['parse_error'] ?? 'ZIP 中没有可导入的目录内容'), 42243);
        }

        $created = Db::transaction(function () use ($resourceId, $relation, $entries) {
            return (new FileService())->replaceArchiveDirectoryEntries(
                $resourceId,
                $relation ? (int)$relation->id : null,
                $entries,
                ($relation && $relation->version_id) ? (int)$relation->version_id : null
            );
        });

        return [
            'created' => $created,
            'file_count' => (int)($parsed['file_count'] ?? 0),
            'dir_count' => (int)($parsed['dir_count'] ?? 0),
            'total_size' => (int)($parsed['total_size'] ?? 0),
            'max_depth' => (int)($parsed['max_depth'] ?? 0),
        ];
    }

    /**
     * @return array{items:array,pagination:array}
     */
    public function listResources(array $filters, int $page, int $pageSize): array
    {
        $query = Resource::query()
            ->with([
                'primaryCategory:id,name,slug,content_type,status',
                'tags:id,name,slug,color',
                'coverFile:id,url,path,original_name,file_type,extension',
                'serial:id,resource_id',
                'user:id,username,nickname',
            ])
            ->orderByDesc('id');

        if (!empty($filters['keyword'])) {
            $kw = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', $kw)
                    ->orWhere('resource_no', 'like', $kw)
                    ->orWhere('slug', 'like', $kw)
                    ->orWhere('author_name', 'like', $kw);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', (int)$filters['status']);
        } elseif (!empty($filters['status_in'])) {
            $ids = is_array($filters['status_in'])
                ? $filters['status_in']
                : preg_split('/\s*,\s*/', (string)$filters['status_in'], -1, PREG_SPLIT_NO_EMPTY);
            $ids = array_values(array_unique(array_map('intval', $ids)));
            if ($ids !== []) {
                $query->whereIn('status', $ids);
            }
        }

        if (!empty($filters['content_type'])) {
            $query->where('content_type', (string)$filters['content_type']);
        }

        if (!empty($filters['primary_category_id'])) {
            $query->where('primary_category_id', (int)$filters['primary_category_id']);
        }

        $source = strtolower(trim((string)($filters['source'] ?? 'all')));
        if ($source === 'admin') {
            $query->whereNotNull('admin_id')->whereNull('user_id');
        } elseif ($source === 'user') {
            $query->whereNotNull('user_id');
        }

        if (!empty($filters['created_from'])) {
            $query->where('created_at', '>=', (string)$filters['created_from'] . ' 00:00:00');
        }
        if (!empty($filters['created_to'])) {
            $query->where('created_at', '<=', (string)$filters['created_to'] . ' 23:59:59');
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $resource) {
            $items[] = $this->formatListItem($resource);
        }

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
        ];
    }

    public function detail(int $id): array
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()
            ->with([
                'primaryCategory:id,name,slug,content_type,status',
                'coverFile:id,url,path,original_name,file_type,extension,disk,metadata',
                'bannerFile:id,url,path,original_name,file_type,extension,disk,metadata',
                'resourceContent',
                'serial',
                'resourceImages' => function ($q) {
                    $q->orderBy('sort')->orderBy('id');
                },
                'resourceImages.file:id,url,path,original_name,file_type,extension,disk,metadata',
                'resourceFileRelations' => function ($q) {
                    $q->where('is_primary', 1)->where('status', 1)->orderByDesc('id');
                },
                'resourceFileRelations.file:id,url,path,original_name,file_type,extension,disk,metadata',
                'resourceDownloadLinks' => function ($q) {
                    $q->orderBy('sort')->orderBy('id');
                },
                'resourceAuditLogs' => function ($q) {
                    $q->orderByDesc('id')->limit(20);
                },
                'user:id,username,nickname',
            ])
            ->find($id);

        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }

        return $this->formatDetail($resource);
    }

    /**
     * 后台发布 / 存草稿
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function publish(array $data): array
    {
        $normalized = $this->normalize($data);
        $this->assertBusinessRules($normalized);

        $adminId = AdminAuth::id();
        $publisherUserId = AdminAuth::userId();

        /** @var array{resource:Resource,serial_id:?int,detail_template:string} $resource */
        $resource = Db::transaction(function () use ($normalized, $adminId, $publisherUserId) {
            $packageFile = null;
            $fileSize = 0;
            if (!empty($normalized['package_file_id'])) {
                $packageFile = $this->requireFile((int)$normalized['package_file_id']);
                $fileSize = (int)($packageFile->file_size ?? 0);
            }

            $status = (int)$normalized['status'];
            $now = date('Y-m-d H:i:s');

            $resource = Resource::query()->create([
                'resource_no' => $this->generateResourceNo(),
                'user_id' => $publisherUserId,
                'admin_id' => $adminId,
                'primary_category_id' => $normalized['primary_category_id'],
                'content_type' => $normalized['content_type'],
                'title' => $normalized['title'],
                'subtitle' => $normalized['subtitle'],
                'slug' => $normalized['slug'],
                'summary' => $normalized['summary'],
                'cover_file_id' => $normalized['cover_file_id'],
                'banner_file_id' => $normalized['banner_file_id'],
                'author_name' => $normalized['author_name'],
                'version_name' => $normalized['version_name'],
                'language' => $normalized['language'],
                'platform' => $normalized['platform'],
                'runtime_environment' => $normalized['runtime_environment'],
                'file_size' => $fileSize,
                'access_type' => $normalized['access_type'],
                'price' => $normalized['price'],
                'points_price' => $normalized['points_price'],
                'allow_comment' => $normalized['allow_comment'],
                'allow_download' => $normalized['allow_download'],
                'allow_preview' => $normalized['allow_preview'],
                'is_featured' => $normalized['is_featured'],
                'is_top' => $normalized['is_top'],
                'is_original' => $normalized['is_original'],
                'status' => $status,
                'reject_reason' => '',
                'sort' => $normalized['sort'],
                'published_at' => $status === 2 ? $now : null,
                'last_updated_at' => $now,
                'seo_title' => $normalized['seo_title'],
                'seo_keywords' => $normalized['seo_keywords'],
                'seo_description' => $normalized['seo_description'],
                'extra_data' => $normalized['extra_data'],
            ]);

            ResourceContent::query()->create([
                'resource_id' => $resource->id,
                'introduction' => $normalized['summary'],
                'content' => $normalized['content']['content'],
                'installation' => $normalized['content']['installation'],
                'usage_instructions' => $normalized['content']['usage_instructions'],
                'system_requirements' => $normalized['content']['system_requirements'],
                'changelog' => $normalized['content']['changelog'],
                'purchase_notice' => $normalized['content']['purchase_notice'],
                'download_notice' => $normalized['content']['download_notice'],
                'editor_type' => $normalized['content']['editor_type'],
                'content_blocks' => $normalized['content']['content_blocks'],
                'toc_data' => null,
            ]);

            ResourceCategory::query()->create([
                'resource_id' => $resource->id,
                'category_id' => $normalized['primary_category_id'],
                'is_primary' => 1,
                'sort' => 0,
            ]);

            Category::query()
                ->where('id', $normalized['primary_category_id'])
                ->increment('resource_count');

            $versionId = null;
            $versionName = $normalized['version_name'] !== ''
                ? $normalized['version_name']
                : ($packageFile ? '1.0.0' : '');

            if ($versionName !== '') {
                $version = ResourceVersion::query()->create([
                    'resource_id' => $resource->id,
                    'version_no' => $versionName,
                    'version_name' => $versionName,
                    'description' => '',
                    'changelog' => $normalized['content']['changelog'],
                    'file_size' => $fileSize,
                    'is_current' => 1,
                    'status' => 1,
                    'published_at' => $status === 2 ? $now : null,
                    'created_by' => $adminId,
                    'created_by_user_id' => AdminAuth::userId(),
                ]);
                $versionId = (int)$version->id;

                if ($resource->version_name === '' || $resource->version_name === null) {
                    $resource->version_name = $versionName;
                    $resource->save();
                }
            }

            $this->replaceImages(
                (int)$resource->id,
                $versionId,
                $normalized['cover_file_id'],
                $normalized['banner_file_id'],
                $normalized['gallery_file_ids']
            );

            if ($packageFile) {
                $this->replacePrimaryPackage((int)$resource->id, $versionId, $packageFile);
            }

            $this->syncDownloadLinks((int)$resource->id, $versionId, $normalized['download_links']);
            $this->syncTags($resource, $normalized['tag_names']);

            ResourceStatistic::query()->create([
                'resource_id' => $resource->id,
                'view_count' => 0,
                'unique_view_count' => 0,
                'download_count' => 0,
                'purchase_count' => 0,
                'like_count' => 0,
                'favorite_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'rating_count' => 0,
                'rating_total' => 0,
                'rating_average' => 0,
                'revenue_amount' => 0,
            ]);

            $serialId = $this->syncSerial($resource, $normalized);

            return [
                'resource' => $resource->fresh(),
                'serial_id' => $serialId,
                'detail_template' => $normalized['detail_template'],
            ];
        });

        if ((int)$resource['resource']->status === 2 && !empty($normalized['package_file_id'])) {
            $this->queueSerialSplit((int)$resource['resource']->id, (int)$normalized['package_file_id']);
        }

        return $this->format($resource['resource'], [
            'serial_id' => $resource['serial_id'],
            'detail_template' => $resource['detail_template'],
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }

        $normalized = $this->normalize($data, $id);
        $this->assertBusinessRules($normalized);

        $beforeStatus = (int)$resource->status;
        $adminId = AdminAuth::id();
        $publisherUserId = AdminAuth::userId();

        Db::transaction(function () use ($resource, $normalized, $beforeStatus, $adminId, $publisherUserId) {
            $packageFile = null;
            $fileSize = (int)($resource->file_size ?? 0);
            if (!empty($normalized['package_file_id'])) {
                $packageFile = $this->requireFile((int)$normalized['package_file_id']);
                $fileSize = (int)($packageFile->file_size ?? 0);
            } elseif (array_key_exists('package_file_id', $normalized) && empty($normalized['package_file_id'])) {
                $fileSize = 0;
            }

            $status = (int)$normalized['status'];
            $now = date('Y-m-d H:i:s');
            $oldCategoryId = (int)$resource->primary_category_id;
            $newCategoryId = (int)$normalized['primary_category_id'];

            $publishedAt = $resource->published_at;
            if ($status === 2 && empty($publishedAt)) {
                $publishedAt = $now;
            }

            $resource->fill([
                'primary_category_id' => $newCategoryId,
                'content_type' => $normalized['content_type'],
                'title' => $normalized['title'],
                'subtitle' => $normalized['subtitle'],
                'slug' => $normalized['slug'],
                'summary' => $normalized['summary'],
                'cover_file_id' => $normalized['cover_file_id'],
                'banner_file_id' => $normalized['banner_file_id'],
                'author_name' => $normalized['author_name'],
                'version_name' => $normalized['version_name'] !== ''
                    ? $normalized['version_name']
                    : $resource->version_name,
                'language' => $normalized['language'],
                'platform' => $normalized['platform'],
                'runtime_environment' => $normalized['runtime_environment'],
                'file_size' => $fileSize,
                'access_type' => $normalized['access_type'],
                'price' => $normalized['price'],
                'points_price' => $normalized['points_price'],
                'allow_comment' => $normalized['allow_comment'],
                'allow_download' => $normalized['allow_download'],
                'allow_preview' => $normalized['allow_preview'],
                'is_featured' => $normalized['is_featured'],
                'is_top' => $normalized['is_top'],
                'is_original' => $normalized['is_original'],
                'status' => $status,
                'reject_reason' => $status === 2 ? '' : ($resource->reject_reason ?? ''),
                'sort' => $normalized['sort'],
                'published_at' => $publishedAt,
                'last_updated_at' => $now,
                'seo_title' => $normalized['seo_title'],
                'seo_keywords' => $normalized['seo_keywords'],
                'seo_description' => $normalized['seo_description'],
                'extra_data' => $normalized['extra_data'],
            ]);
            if ($resource->admin_id === null && $resource->user_id === null) {
                $resource->admin_id = $adminId;
                $resource->user_id = $publisherUserId;
            } elseif ($resource->user_id === null && $publisherUserId) {
                $resource->user_id = $publisherUserId;
            }
            $resource->save();

            if ($oldCategoryId !== $newCategoryId) {
                $this->syncPrimaryCategoryLink((int)$resource->id, $oldCategoryId, $newCategoryId);
            }

            $content = ResourceContent::query()->where('resource_id', $resource->id)->first();
            $contentPayload = [
                'introduction' => $normalized['summary'],
                'content' => $normalized['content']['content'],
                'installation' => $normalized['content']['installation'],
                'usage_instructions' => $normalized['content']['usage_instructions'],
                'system_requirements' => $normalized['content']['system_requirements'],
                'changelog' => $normalized['content']['changelog'],
                'purchase_notice' => $normalized['content']['purchase_notice'],
                'download_notice' => $normalized['content']['download_notice'],
                'editor_type' => $normalized['content']['editor_type'],
                'content_blocks' => $normalized['content']['content_blocks'],
            ];
            if ($content) {
                $content->fill($contentPayload)->save();
            } else {
                ResourceContent::query()->create(array_merge($contentPayload, [
                    'resource_id' => $resource->id,
                    'content_blocks' => $normalized['content']['content_blocks'],
                    'toc_data' => null,
                ]));
            }

            $versionId = ResourceVersion::query()
                ->where('resource_id', $resource->id)
                ->where('is_current', 1)
                ->value('id');
            $versionId = $versionId ? (int)$versionId : null;

            $this->replaceImages(
                (int)$resource->id,
                $versionId,
                $normalized['cover_file_id'],
                $normalized['banner_file_id'],
                $normalized['gallery_file_ids']
            );

            if ($packageFile) {
                $this->replacePrimaryPackage((int)$resource->id, $versionId, $packageFile);
            } elseif (empty($normalized['package_file_id'])) {
                $this->clearPrimaryPackage((int)$resource->id);
            }

            $this->syncDownloadLinks((int)$resource->id, $versionId, $normalized['download_links']);
            $this->syncTags($resource, $normalized['tag_names']);

            $this->syncSerial($resource, $normalized);

            if ($beforeStatus === 4 && $status === 2) {
                $this->writeAuditLog($resource, 'restore', $beforeStatus, 2, '重新上架');
            }
        });

        if ((int)$normalized['status'] === 2 && !empty($normalized['package_file_id'])) {
            $this->queueSerialSplit((int)$resource->id, (int)$normalized['package_file_id']);
        }

        return $this->detail($id);
    }

    protected function queueSerialSplit(int $resourceId, int $fileId): void
    {
        /** @var File|null $file */
        $file = File::query()->find($fileId);
        if (!$file) {
            return;
        }
        $metadata = is_array($file->metadata) ? $file->metadata : [];
        $staging = is_array($metadata['staging'] ?? null) ? $metadata['staging'] : [];
        if (empty($staging['local_path']) || !is_file((string)$staging['local_path'])) {
            return; // Existing remote-only files keep the manual import fallback.
        }
        if (in_array(($staging['split_status'] ?? ''), ['queued', 'processing', 'completed'], true)) {
            return;
        }
        $staging['split_status'] = 'queued';
        $staging['resource_id'] = $resourceId;
        $staging['queued_at'] = date('Y-m-d H:i:s');
        $metadata['staging'] = $staging;
        $file->metadata = $metadata;
        $file->save();

        try {
            RedisQueue::send('novel-split', ['resource_id' => $resourceId, 'file_id' => $fileId]);
        } catch (\Throwable $e) {
            $staging['split_status'] = 'queue_failed';
            $staging['error'] = $e->getMessage();
            $metadata['staging'] = $staging;
            $file->metadata = $metadata;
            $file->save();
            // Publishing has already committed. Keep the source file and expose a
            // retryable state instead of returning an error that may cause a duplicate publish.
        }
    }

    public function destroy(int $id): void
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }

        Db::transaction(function () use ($resource) {
            $categoryId = (int)$resource->primary_category_id;
            $resource->delete();

            if ($categoryId > 0) {
                $this->decrementCategoryCount($categoryId);
            }
        });
    }

    public function approve(int $id): array
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }
        if ($resource->user_id === null) {
            throw new BusinessException('仅用户投稿资源需要审核', 42201);
        }
        if ((int)$resource->status !== 1) {
            throw new BusinessException('仅待审核资源可通过审核', 42201);
        }

        $before = (int)$resource->status;
        $now = date('Y-m-d H:i:s');

        Db::transaction(function () use ($resource, $before, $now) {
            $resource->status = 2;
            $resource->reject_reason = '';
            if (empty($resource->published_at)) {
                $resource->published_at = $now;
            }
            $resource->last_updated_at = $now;
            $resource->save();

            $this->writeAuditLog($resource, 'approve', $before, 2, '审核通过');
        });

        return $this->detail($id);
    }

    public function reject(int $id, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessException('请填写拒绝原因', 42201);
        }

        /** @var Resource|null $resource */
        $resource = Resource::query()->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }
        if ($resource->user_id === null) {
            throw new BusinessException('仅用户投稿资源可拒绝', 42201);
        }
        if ((int)$resource->status !== 1) {
            throw new BusinessException('仅待审核资源可拒绝', 42201);
        }

        $before = (int)$resource->status;

        Db::transaction(function () use ($resource, $before, $reason) {
            $resource->status = 3;
            $resource->reject_reason = $reason;
            $resource->last_updated_at = date('Y-m-d H:i:s');
            $resource->save();

            $this->writeAuditLog($resource, 'reject', $before, 3, $reason);
        });

        return $this->detail($id);
    }

    public function offline(int $id, ?string $reason = null): array
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }
        if ((int)$resource->status !== 2) {
            throw new BusinessException('仅已发布资源可下架', 42201);
        }

        $before = (int)$resource->status;
        $reason = trim((string)$reason);

        Db::transaction(function () use ($resource, $before, $reason) {
            $resource->status = 4;
            $resource->last_updated_at = date('Y-m-d H:i:s');
            $resource->save();

            $this->writeAuditLog(
                $resource,
                'offline',
                $before,
                4,
                $reason !== '' ? $reason : '下架'
            );
        });

        return $this->detail($id);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function normalize(array $data, ?int $exceptId = null): array
    {
        $categoryId = (int)($data['primary_category_id'] ?? 0);
        $category = Category::query()->find($categoryId);
        if (!$category || (int)$category->status !== 1) {
            throw new BusinessException('分类不存在或已禁用', 40441);
        }

        $templates = $this->resolveCategoryTemplates($category, $data);
        $detailTemplate = $templates['detail_template'];
        $contentType = $templates['content_type'];
        $readerMode = $templates['reader_mode'];
        $contentMode = $templates['content_mode'];

        $accessType = trim((string)($data['access_type'] ?? 'free'));
        if (!in_array($accessType, self::ACCESS_TYPES, true)) {
            throw new BusinessException('访问方式无效', 42201);
        }

        // 后台创建/更新：永不保留 status=1，1 强制视为直接发布
        $status = $this->coerceAdminStatus((int)($data['status'] ?? 0));

        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new BusinessException('标题不能为空', 42201);
        }

        $slug = trim((string)($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'r-' . date('ymdHis') . random_int(100, 999);
        }
        $this->assertUniqueSlug($slug, $exceptId);

        $coverFileId = !empty($data['cover_file_id']) ? (int)$data['cover_file_id'] : null;
        if (!$coverFileId && in_array($detailTemplate, ['marketplace', 'gallery', 'serial'], true)) {
            throw new BusinessException('请选择封面', 42201);
        }
        if ($coverFileId) {
            $this->requireFile($coverFileId);
        }

        $bannerFileId = !empty($data['banner_file_id']) ? (int)$data['banner_file_id'] : null;
        if ($bannerFileId) {
            $this->requireFile($bannerFileId);
        }

        $galleryIds = [];
        foreach ((array)($data['gallery_file_ids'] ?? []) as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $this->requireFile($id);
                $galleryIds[] = $id;
            }
        }
        $galleryIds = array_values(array_unique($galleryIds));

        $packageFileId = !empty($data['package_file_id']) ? (int)$data['package_file_id'] : null;
        if ($packageFileId) {
            $this->requireFile($packageFileId);
        }

        $downloadLinks = $this->normalizeDownloadLinks($data['download_links'] ?? []);

        $content = is_array($data['content'] ?? null) ? $data['content'] : [];
        $html = (string)($content['content'] ?? '');
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');
        if ($plain === '' && $detailTemplate !== 'gallery') {
            throw new BusinessException('请填写详情内容', 42201);
        }

        $price = round((float)($data['price'] ?? 0), 2);
        $pointsPrice = max(0, (int)($data['points_price'] ?? 0));

        $accessPassword = trim((string)($data['access_password'] ?? ''));
        $extraData = is_array($data['extra_data'] ?? null) ? $data['extra_data'] : [];
        if ($accessType === 'password') {
            if ($accessPassword === '') {
                throw new BusinessException('请填写访问密码', 42201);
            }
            $extraData['access_password'] = $accessPassword;
        } else {
            unset($extraData['access_password']);
        }
        $extraData['detail_template'] = $detailTemplate;
        if ($detailTemplate === 'serial') {
            $extraData['reader_mode'] = $readerMode;
            $extraData['content_mode'] = $contentMode;
        } else {
            unset($extraData['reader_mode'], $extraData['content_mode']);
        }

        $serial = $this->normalizeSerial($data, $detailTemplate, $readerMode);

        return [
            'primary_category_id' => $categoryId,
            'content_type' => $contentType,
            'detail_template' => $detailTemplate,
            'reader_mode' => $readerMode,
            'content_mode' => $contentMode,
            'title' => $title,
            'subtitle' => trim((string)($data['subtitle'] ?? '')),
            'slug' => $slug,
            'summary' => trim((string)($data['summary'] ?? '')),
            'cover_file_id' => $coverFileId,
            'banner_file_id' => $bannerFileId,
            'gallery_file_ids' => $galleryIds,
            'package_file_id' => $packageFileId,
            'download_links' => $downloadLinks,
            'content' => [
                'editor_type' => (string)($content['editor_type'] ?? 'html') ?: 'html',
                'content' => $html,
                'content_blocks' => $this->normalizeContentBlocks($content['content_blocks'] ?? [], $html),
                'installation' => (string)($content['installation'] ?? ''),
                'usage_instructions' => (string)($content['usage_instructions'] ?? ''),
                'system_requirements' => (string)($content['system_requirements'] ?? ''),
                'changelog' => (string)($content['changelog'] ?? ''),
                'purchase_notice' => (string)($content['purchase_notice'] ?? ''),
                'download_notice' => (string)($content['download_notice'] ?? ''),
            ],
            'access_type' => $accessType,
            'price' => $price,
            'points_price' => $pointsPrice,
            'allow_comment' => !empty($data['allow_comment']) ? 1 : 0,
            'allow_download' => !empty($data['allow_download']) ? 1 : 0,
            'allow_preview' => array_key_exists('allow_preview', $data)
                ? (!empty($data['allow_preview']) ? 1 : 0)
                : 1,
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'is_top' => !empty($data['is_top']) ? 1 : 0,
            'is_original' => !empty($data['is_original']) ? 1 : 0,
            'author_name' => trim((string)($data['author_name'] ?? '')),
            'version_name' => trim((string)($data['version_name'] ?? '')),
            'language' => trim((string)($data['language'] ?? '')),
            'platform' => trim((string)($data['platform'] ?? '')),
            'runtime_environment' => trim((string)($data['runtime_environment'] ?? '')),
            'sort' => max(0, (int)($data['sort'] ?? 0)),
            'seo_title' => trim((string)($data['seo_title'] ?? '')),
            'seo_keywords' => trim((string)($data['seo_keywords'] ?? '')),
            'seo_description' => trim((string)($data['seo_description'] ?? '')),
            'tag_names' => array_values(array_unique(array_filter(array_map(
                static fn ($name) => mb_substr(trim((string)$name), 0, 50),
                is_array($data['tag_names'] ?? null) ? $data['tag_names'] : []
            )))),
            'status' => $status,
            'extra_data' => $extraData !== [] ? $extraData : null,
            'serial' => $serial,
        ];
    }

    /**
     * 后台创建/更新状态：仅允许 0/2；客户端传 1 时强制发布为 2。
     */
    protected function coerceAdminStatus(int $status): int
    {
        if ($status === 1) {
            return 2;
        }
        if (!in_array($status, [0, 2], true)) {
            throw new BusinessException('发布状态无效', 42201);
        }

        return $status;
    }

    /** @return list<array<string,mixed>> */
    protected function normalizeContentBlocks(mixed $raw, string $fallbackHtml): array
    {
        $blocks = [];
        foreach ((array)$raw as $index => $block) {
            if (!is_array($block)) continue;
            $type = (string)($block['type'] ?? 'public');
            if (!in_array($type, ['public', 'hidden'], true)) continue;
            $content = (string)($block['content'] ?? '');
            if (trim(strip_tags($content)) === '') continue;
            $accessType = (string)($block['access_type'] ?? ($type === 'hidden' ? 'purchase' : 'free'));
            if ($type === 'hidden' && !in_array($accessType, ['purchase', 'member'], true)) {
                $accessType = 'purchase';
            }
            $blocks[] = [
                'id' => (string)($block['id'] ?? $type.'-'.$index),
                'type' => $type,
                'title' => trim((string)($block['title'] ?? ($type === 'hidden' ? '付费内容' : '公开内容'))),
                'access_type' => $type === 'hidden' ? $accessType : 'free',
                'content' => $content,
            ];
        }
        if ($blocks === [] && trim(strip_tags($fallbackHtml)) !== '') {
            $blocks[] = [
                'id' => 'public-main',
                'type' => 'public',
                'title' => '公开内容',
                'access_type' => 'free',
                'content' => $fallbackHtml,
            ];
        }
        return $blocks;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{detail_template:string,content_type:string,reader_mode:string,content_mode:string}
     */
    protected function resolveCategoryTemplates(Category $category, array $data): array
    {
        $config = CategoryDisplayConfig::query()->where('category_id', $category->id)->first();
        $detailConfig = is_array($config?->detail_config) ? $config->detail_config : [];
        $listConfig = is_array($config?->list_config) ? $config->list_config : [];

        $detailTemplate = $this->normalizeDetailTemplate(
            trim((string)($data['detail_template'] ?? $detailConfig['detail_template'] ?? $category->content_type ?? 'marketplace'))
        );
        if (!in_array($detailTemplate, self::DETAIL_TEMPLATES, true)) {
            $detailTemplate = 'marketplace';
        }

        $contentType = trim((string)($data['content_type'] ?? $category->content_type ?? ''));
        if ($contentType === '' || !in_array($contentType, self::CONTENT_TYPES, true)) {
            $contentType = $detailTemplate;
        }
        if ($detailTemplate === 'serial') {
            $contentType = 'serial';
        }

        $readerMode = '';
        $contentMode = '';
        if ($detailTemplate === 'serial') {
            $readerMode = strtolower(trim((string)($data['reader_mode'] ?? $detailConfig['reader_mode'] ?? 'novel')));
            if (!in_array($readerMode, ['novel', 'comic', 'video'], true)) {
                $readerMode = 'novel';
            }
            $contentMode = strtolower(trim((string)($data['content_mode'] ?? $detailConfig['content_mode'] ?? '')));
            if (!in_array($contentMode, ['chapters', 'episodes'], true)) {
                $contentMode = $readerMode === 'video' ? 'episodes' : 'chapters';
            }
        }

        unset($listConfig);

        return [
            'detail_template' => $detailTemplate,
            'content_type' => $contentType,
            'reader_mode' => $readerMode,
            'content_mode' => $contentMode,
        ];
    }

    protected function normalizeDetailTemplate(string $code): string
    {
        return match (trim($code)) {
            'standard', 'source' => 'marketplace',
            'reader' => 'serial',
            'forum' => 'article',
            default => trim($code),
        };
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    protected function normalizeSerial(array $data, string $detailTemplate, string $readerMode): ?array
    {
        if ($detailTemplate !== 'serial') {
            return null;
        }

        $serial = is_array($data['serial'] ?? null) ? $data['serial'] : [];
        $type = trim((string)($serial['serial_type'] ?? ''));
        if ($type === '') {
            $type = match ($readerMode) {
                'comic' => 'comic',
                'video' => 'anime',
                default => 'novel',
            };
        }
        if (!in_array($type, self::SERIAL_TYPES, true)) {
            throw new BusinessException('连载类型无效', 42201);
        }

        $serialStatus = trim((string)($serial['serial_status'] ?? 'ongoing'));
        if (!in_array($serialStatus, self::SERIAL_STATUS, true)) {
            $serialStatus = 'ongoing';
        }

        $year = $serial['release_year'] ?? null;
        $year = ($year === null || $year === '') ? null : (int)$year;

        return [
            'serial_type' => $type,
            'serial_status' => $serialStatus,
            'author' => trim((string)($serial['author'] ?? '')),
            'artist' => trim((string)($serial['artist'] ?? '')),
            'director' => trim((string)($serial['director'] ?? '')),
            'studio' => trim((string)($serial['studio'] ?? '')),
            'region' => trim((string)($serial['region'] ?? '')),
            'language' => trim((string)($serial['language'] ?? '')),
            'age_rating' => trim((string)($serial['age_rating'] ?? '')),
            'release_year' => $year,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function assertBusinessRules(array $data): void
    {
        if ($data['access_type'] === 'paid' && !($data['price'] > 0)) {
            throw new BusinessException('付费资源请填写价格', 42201);
        }

        $detail = $data['detail_template'];
        if ($detail === 'marketplace' && empty($data['download_links'])) {
            throw new BusinessException('商城资源请至少添加一条下载链接', 42201);
        }

        if ($detail === 'gallery'
            && empty($data['gallery_file_ids'])
            && empty($data['download_links'])
        ) {
            throw new BusinessException('图集请至少添加预览图或下载链接', 42201);
        }
    }

    /**
     * @param mixed $raw
     * @return list<array<string, mixed>>
     */
    protected function normalizeDownloadLinks(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        $sort = 0;
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = trim((string)($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                throw new BusinessException('下载链接须以 http:// 或 https:// 开头', 42201);
            }

            $provider = strtolower(trim((string)($item['provider'] ?? 'custom')));
            if (!in_array($provider, self::DOWNLOAD_PROVIDERS, true)) {
                $provider = 'custom';
            }

            $name = trim((string)($item['name'] ?? ''));
            if ($name === '') {
                $name = $this->downloadProviderLabel($provider);
            }

            $expiredAt = trim((string)($item['expired_at'] ?? ''));
            if ($expiredAt !== '' && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $expiredAt)) {
                throw new BusinessException('下载链接失效时间格式无效', 42201);
            }

            $out[] = [
                'provider' => $provider,
                'name' => mb_substr($name, 0, 100),
                'url' => mb_substr($url, 0, 1000),
                'access_code' => mb_substr(trim((string)($item['access_code'] ?? '')), 0, 64),
                'decompression_password' => mb_substr(trim((string)($item['decompression_password'] ?? '')), 0, 64),
                'sort' => isset($item['sort']) ? max(0, (int)$item['sort']) : $sort,
                'status' => array_key_exists('status', $item) ? ((int)$item['status'] === 0 ? 0 : 1) : 1,
                'expired_at' => $expiredAt !== '' ? $expiredAt : null,
            ];
            $sort++;
        }

        return $out;
    }

    protected function downloadProviderLabel(string $provider): string
    {
        return match ($provider) {
            'baidu' => '百度网盘',
            'quark' => '夸克网盘',
            'aliyun' => '阿里云盘',
            'lanzou' => '蓝奏云',
            'onedrive' => 'OneDrive',
            default => '自定义链接',
        };
    }

    /**
     * 全量替换资源下载链接
     *
     * @param list<array<string, mixed>> $links
     */
    protected function syncDownloadLinks(int $resourceId, ?int $versionId, array $links): void
    {
        ResourceDownloadLink::query()->where('resource_id', $resourceId)->forceDelete();

        foreach ($links as $index => $link) {
            $row = [
                'resource_id' => $resourceId,
                'version_id' => $versionId,
                'provider' => $link['provider'],
                'name' => $link['name'],
                'url' => $link['url'],
                'access_code' => (string)($link['access_code'] ?? ''),
                'decompression_password' => (string)($link['decompression_password'] ?? ''),
                'sort' => (int)($link['sort'] ?? $index),
                'status' => (int)($link['status'] ?? 1),
                'download_count' => 0,
            ];
            if (!empty($link['expired_at'])) {
                $row['expired_at'] = $link['expired_at'];
            }
            ResourceDownloadLink::query()->create($row);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function formatDownloadLinks(Resource $resource): array
    {
        $out = [];
        foreach ($resource->resourceDownloadLinks ?? [] as $link) {
            $out[] = [
                'id' => (int)$link->id,
                'provider' => (string)$link->provider,
                'name' => (string)$link->name,
                'url' => (string)$link->url,
                'access_code' => (string)($link->access_code ?? ''),
                'decompression_password' => (string)($link->decompression_password ?? ''),
                'sort' => (int)$link->sort,
                'status' => (int)$link->status,
                'download_count' => (int)$link->download_count,
                'expired_at' => $this->formatDatetime($link->expired_at),
                'created_at' => $this->formatDatetime($link->created_at),
            ];
        }

        return $out;
    }

    protected function assertUniqueSlug(string $slug, ?int $exceptId = null): void
    {
        $query = Resource::query()->where('slug', $slug);
        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }
        if ($query->exists()) {
            throw new BusinessException('访问路径已被占用，请更换', 42201);
        }
    }

    protected function requireFile(int $fileId): File
    {
        /** @var File|null $file */
        $file = File::query()->find($fileId);
        if (!$file || (int)$file->status !== 1) {
            throw new BusinessException("文件不存在或已删除（ID: {$fileId}）", 40442);
        }

        return $file;
    }

    protected function resolvePackageFileType(File $file): string
    {
        $ext = strtolower((string)$file->extension);
        return in_array($ext, self::ARCHIVE_EXT, true) ? 'archive' : 'other';
    }

    protected function generateResourceNo(): string
    {
        for ($i = 0; $i < 8; $i++) {
            $no = 'R' . date('ymd') . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            if (!Resource::query()->where('resource_no', $no)->exists()) {
                return $no;
            }
        }

        return 'R' . date('ymdHis') . random_int(100, 999);
    }

    /**
     * @param list<int> $galleryFileIds
     */
    protected function replaceImages(
        int $resourceId,
        ?int $versionId,
        ?int $coverFileId,
        ?int $bannerFileId,
        array $galleryFileIds
    ): void {
        ResourceImage::query()->where('resource_id', $resourceId)->delete();

        $sort = 0;
        if (!empty($coverFileId)) {
            ResourceImage::query()->create([
                'resource_id' => $resourceId,
                'version_id' => $versionId,
                'file_id' => $coverFileId,
                'image_type' => 'cover',
                'is_cover' => 1,
                'sort' => $sort++,
            ]);
        }
        if (!empty($bannerFileId)) {
            ResourceImage::query()->create([
                'resource_id' => $resourceId,
                'version_id' => $versionId,
                'file_id' => $bannerFileId,
                'image_type' => 'banner',
                'is_cover' => 0,
                'sort' => $sort++,
            ]);
        }
        foreach ($galleryFileIds as $fileId) {
            ResourceImage::query()->create([
                'resource_id' => $resourceId,
                'version_id' => $versionId,
                'file_id' => $fileId,
                'image_type' => 'gallery',
                'is_cover' => 0,
                'sort' => $sort++,
            ]);
        }
    }

    protected function replacePrimaryPackage(int $resourceId, ?int $versionId, File $packageFile): void
    {
        /** @var ResourceFileRelation|null $existing */
        $existing = ResourceFileRelation::query()
            ->where('resource_id', $resourceId)
            ->where('is_primary', 1)
            ->orderByDesc('id')
            ->first();

        if ($existing && (int)$existing->file_id === (int)$packageFile->id) {
            return;
        }

        if ($existing) {
            ResourceFileDirectory::query()
                ->where('resource_file_id', $existing->id)
                ->delete();
            $existing->delete();
        }

        $relation = ResourceFileRelation::query()->create([
            'resource_id' => $resourceId,
            'version_id' => $versionId,
            'file_id' => (int)$packageFile->id,
            'file_type' => $this->resolvePackageFileType($packageFile),
            'download_name' => (string)($packageFile->original_name ?: $packageFile->path),
            'download_count' => 0,
            'is_primary' => 1,
            'status' => 1,
            'metadata' => null,
        ]);

        (new FileService())->persistArchiveDirectories(
            $resourceId,
            (int)$relation->id,
            $packageFile,
            $versionId
        );
    }

    protected function clearPrimaryPackage(int $resourceId): void
    {
        $relations = ResourceFileRelation::query()
            ->where('resource_id', $resourceId)
            ->where('is_primary', 1)
            ->get();

        foreach ($relations as $relation) {
            ResourceFileDirectory::query()
                ->where('resource_file_id', $relation->id)
                ->delete();
            $relation->delete();
        }
    }

    /**
     * @param array<string, mixed> $normalized
     */
    protected function syncSerial(Resource $resource, array $normalized): ?int
    {
        if ($normalized['detail_template'] !== 'serial' || empty($normalized['serial'])) {
            $existingId = Serial::query()->where('resource_id', $resource->id)->value('id');

            return $existingId ? (int)$existingId : null;
        }

        $serialPayload = $normalized['serial'];
        $payload = [
            'serial_type' => $serialPayload['serial_type'],
            'author' => $serialPayload['author'] !== '' ? $serialPayload['author'] : $normalized['author_name'],
            'artist' => $serialPayload['artist'],
            'director' => $serialPayload['director'],
            'studio' => $serialPayload['studio'],
            'region' => $serialPayload['region'],
            'language' => $serialPayload['language'] !== '' ? $serialPayload['language'] : $normalized['language'],
            'age_rating' => $serialPayload['age_rating'],
            'serial_status' => $serialPayload['serial_status'],
            'release_year' => $serialPayload['release_year'],
            'metadata' => [
                'reader_mode' => $normalized['reader_mode'],
                'content_mode' => $normalized['content_mode'],
            ],
        ];

        /** @var Serial|null $serial */
        $serial = Serial::query()->where('resource_id', $resource->id)->first();
        if ($serial) {
            $serial->fill($payload)->save();
            return (int)$serial->id;
        }

        $serial = Serial::query()->create(array_merge($payload, [
            'resource_id' => $resource->id,
            'total_volumes' => 0,
            'total_chapters' => 0,
            'latest_chapter_id' => null,
            'latest_chapter_title' => '',
            'latest_updated_at' => null,
        ]));

        return (int)$serial->id;
    }

    protected function syncPrimaryCategoryLink(int $resourceId, int $oldCategoryId, int $newCategoryId): void
    {
        ResourceCategory::query()
            ->where('resource_id', $resourceId)
            ->where('is_primary', 1)
            ->delete();

        ResourceCategory::query()->create([
            'resource_id' => $resourceId,
            'category_id' => $newCategoryId,
            'is_primary' => 1,
            'sort' => 0,
        ]);

        $this->decrementCategoryCount($oldCategoryId);
        Category::query()->where('id', $newCategoryId)->increment('resource_count');
    }

    protected function syncTags(Resource $resource, array $names): void
    {
        $ids = [];
        foreach (array_slice($names, 0, 20) as $name) {
            $tag = Tag::query()->where('name', $name)->first();
            if (!$tag) {
                $baseSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name) ?? '', '-'));
                $slug = $baseSlug !== '' ? $baseSlug : 'tag-' . substr(sha1($name), 0, 12);
                $candidate = $slug;
                $suffix = 1;
                while (Tag::query()->where('slug', $candidate)->exists()) {
                    $candidate = $slug . '-' . $suffix++;
                }
                $tag = Tag::query()->create([
                    'name' => $name,
                    'slug' => $candidate,
                    'color' => '',
                    'description' => '',
                    'resource_count' => 0,
                    'status' => 1,
                    'sort' => 0,
                ]);
            }
            $ids[] = (int)$tag->id;
        }
        $resource->tags()->sync($ids);
        Tag::query()->whereIn('id', $ids)->get()->each(function (Tag $tag) {
            $tag->resource_count = $tag->resources()->where('resources.status', 2)->count();
            $tag->save();
        });
    }

    protected function decrementCategoryCount(int $categoryId): void
    {
        if ($categoryId <= 0) {
            return;
        }

        /** @var Category|null $category */
        $category = Category::query()->find($categoryId);
        if (!$category) {
            return;
        }

        $count = max(0, (int)$category->resource_count - 1);
        $category->resource_count = $count;
        $category->save();
    }

    protected function writeAuditLog(
        Resource $resource,
        string $action,
        int $beforeStatus,
        int $afterStatus,
        string $reason = ''
    ): void {
        ResourceAuditLog::query()->create([
            'resource_id' => $resource->id,
            'admin_id' => AdminAuth::id(),
            'user_id' => AdminAuth::userId(),
            'action' => $action,
            'before_status' => $beforeStatus,
            'after_status' => $afterStatus,
            'reason' => $reason,
            'snapshot' => [
                'title' => $resource->title,
                'resource_no' => $resource->resource_no,
                'user_id' => $resource->user_id,
                'status' => $afterStatus,
            ],
            'ip_address' => $this->requestIp(),
        ]);
    }

    protected function requestIp(): string
    {
        try {
            $req = request();
            if ($req && method_exists($req, 'getRealIp')) {
                return (string)$req->getRealIp();
            }
        } catch (\Throwable) {
        }

        return '';
    }

    protected function resolveSource(Resource $resource): string
    {
        if ($resource->user_id !== null) {
            return 'user';
        }
        if ($resource->admin_id !== null) {
            return 'admin';
        }

        return 'admin';
    }

    protected function resolveDetailTemplate(Resource $resource): string
    {
        $detailTemplate = '';
        if (is_array($resource->extra_data)) {
            $detailTemplate = (string)($resource->extra_data['detail_template'] ?? '');
        }
        if ($detailTemplate === '') {
            $detailTemplate = (string)$resource->content_type;
        }

        return $this->normalizeDetailTemplate($detailTemplate);
    }

    protected function formatDatetime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        if (is_object($value) && method_exists($value, 'format')) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string)$value;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function formatFileStub(?File $file): ?array
    {
        if (!$file) {
            return null;
        }

        $metadata = is_array($file->metadata) ? $file->metadata : null;

        return [
            'id' => (int)$file->id,
            'url' => (string)($file->url ?? ''),
            'original_name' => (string)($file->original_name ?? ''),
            'file_type' => (string)($file->file_type ?? ''),
            'extension' => (string)($file->extension ?? ''),
            'disk' => (string)($file->disk ?? ''),
            'metadata' => $metadata,
            'fs_id' => isset($metadata['fs_id']) ? (int)$metadata['fs_id'] : null,
            'archive' => is_array($metadata['archive'] ?? null) ? $metadata['archive'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatListItem(Resource $resource): array
    {
        $serialId = $resource->serial?->id ? (int)$resource->serial->id : null;
        $detailTemplate = $this->resolveDetailTemplate($resource);
        $source = $this->resolveSource($resource);
        $cover = $this->formatFileStub($resource->coverFile);

        return [
            'id' => (int)$resource->id,
            'resource_no' => $resource->resource_no,
            'title' => $resource->title,
            'slug' => $resource->slug,
            'content_type' => $resource->content_type,
            'detail_template' => $detailTemplate,
            'primary_category_id' => (int)$resource->primary_category_id,
            'category_name' => $resource->primaryCategory?->name,
            'primary_category' => $resource->primaryCategory ? [
                'id' => (int)$resource->primaryCategory->id,
                'name' => $resource->primaryCategory->name,
                'slug' => $resource->primaryCategory->slug,
                'content_type' => $resource->primaryCategory->content_type,
            ] : null,
            'cover' => $cover,
            'cover_url' => $cover['url'] ?? null,
            'access_type' => $resource->access_type,
            'price' => (float)$resource->price,
            'status' => (int)$resource->status,
            'reject_reason' => $resource->reject_reason,
            'user_id' => $resource->user_id ? (int)$resource->user_id : null,
            'admin_id' => $resource->admin_id ? (int)$resource->admin_id : null,
            'user' => $resource->user ? [
                'id' => (int)$resource->user->id,
                'username' => $resource->user->username,
                'nickname' => $resource->user->nickname,
            ] : null,
            'author_name' => $resource->author_name,
            'source' => $source,
            'serial_id' => $serialId,
            'is_serial' => $detailTemplate === 'serial' || $serialId !== null,
            'published_at' => $this->formatDatetime($resource->published_at),
            'created_at' => $this->formatDatetime($resource->created_at),
            'updated_at' => $this->formatDatetime($resource->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatDetail(Resource $resource): array
    {
        $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
        $detailTemplate = $this->resolveDetailTemplate($resource);
        $serial = $resource->serial;
        $serialId = $serial?->id ? (int)$serial->id : null;
        $content = $resource->resourceContent;

        $gallery = [];
        foreach ($resource->resourceImages ?? [] as $image) {
            if ((string)$image->image_type !== 'gallery') {
                continue;
            }
            $stub = $this->formatFileStub($image->file);
            if ($stub) {
                $gallery[] = $stub;
            }
        }

        $package = null;
        foreach ($resource->resourceFileRelations ?? [] as $relation) {
            if ((int)$relation->is_primary === 1) {
                $package = $this->formatFileStub($relation->file);
                break;
            }
        }

        $readerMode = (string)($extra['reader_mode'] ?? ($serial?->metadata['reader_mode'] ?? ''));
        $contentMode = (string)($extra['content_mode'] ?? ($serial?->metadata['content_mode'] ?? ''));

        $auditLogs = [];
        foreach ($resource->resourceAuditLogs ?? [] as $log) {
            $auditLogs[] = [
                'id' => (int)$log->id,
                'action' => $log->action,
                'before_status' => $log->before_status !== null ? (int)$log->before_status : null,
                'after_status' => $log->after_status !== null ? (int)$log->after_status : null,
                'reason' => $log->reason,
                'admin_id' => $log->admin_id ? (int)$log->admin_id : null,
                'created_at' => $this->formatDatetime($log->created_at),
            ];
        }

        $list = $this->formatListItem($resource);

        return array_merge($list, [
            'subtitle' => $resource->subtitle,
            'summary' => $resource->summary,
            'cover_file_id' => $resource->cover_file_id ? (int)$resource->cover_file_id : null,
            'banner_file_id' => $resource->banner_file_id ? (int)$resource->banner_file_id : null,
            'cover_file' => $this->formatFileStub($resource->coverFile),
            'banner' => $this->formatFileStub($resource->bannerFile),
            'banner_file' => $this->formatFileStub($resource->bannerFile),
            'gallery' => $gallery,
            'package' => $package,
            'package_file' => $package,
            'download_links' => $this->formatDownloadLinks($resource),
            'content' => [
                'editor_type' => $content?->editor_type ?: 'html',
                'content' => (string)($content?->content ?? ''),
                'content_blocks' => is_array($content?->content_blocks) ? $content->content_blocks : [],
                'installation' => (string)($content?->installation ?? ''),
                'usage_instructions' => (string)($content?->usage_instructions ?? ''),
                'system_requirements' => (string)($content?->system_requirements ?? ''),
                'changelog' => (string)($content?->changelog ?? ''),
                'purchase_notice' => (string)($content?->purchase_notice ?? ''),
                'download_notice' => (string)($content?->download_notice ?? ''),
            ],
            'points_price' => (int)$resource->points_price,
            'allow_comment' => (int)$resource->allow_comment,
            'allow_download' => (int)$resource->allow_download,
            'allow_preview' => (int)$resource->allow_preview,
            'is_featured' => (int)$resource->is_featured,
            'is_top' => (int)$resource->is_top,
            'is_original' => (int)$resource->is_original,
            'version_name' => $resource->version_name,
            'language' => $resource->language,
            'platform' => $resource->platform,
            'runtime_environment' => $resource->runtime_environment,
            'file_size' => (int)$resource->file_size,
            'sort' => (int)$resource->sort,
            'seo_title' => $resource->seo_title,
            'seo_keywords' => $resource->seo_keywords,
            'seo_description' => $resource->seo_description,
            'tags' => $resource->tags->map(static fn ($tag) => [
                'id' => (int)$tag->id,
                'name' => (string)$tag->name,
                'slug' => (string)$tag->slug,
                'color' => (string)($tag->color ?? ''),
            ])->values()->all(),
            'extra_data' => $extra !== [] ? $extra : null,
            'access_password' => (string)($extra['access_password'] ?? ''),
            'reader_mode' => $readerMode,
            'content_mode' => $contentMode,
            'serial' => $serial ? [
                'id' => (int)$serial->id,
                'serial_type' => $serial->serial_type,
                'serial_status' => $serial->serial_status,
                'author' => $serial->author,
                'artist' => $serial->artist,
                'director' => $serial->director,
                'studio' => $serial->studio,
                'region' => $serial->region,
                'language' => $serial->language,
                'age_rating' => $serial->age_rating,
                'release_year' => $serial->release_year !== null ? (int)$serial->release_year : null,
                'total_chapters' => (int)$serial->total_chapters,
                'latest_chapter_title' => $serial->latest_chapter_title,
                'metadata' => is_array($serial->metadata) ? $serial->metadata : null,
            ] : null,
            'serial_id' => $serialId,
            'audit_logs' => $auditLogs,
            'last_updated_at' => $this->formatDatetime($resource->last_updated_at),
        ]);
    }

    /**
     * @param array{serial_id?:?int,detail_template?:string} $extra
     * @return array<string, mixed>
     */
    public function format(Resource $resource, array $extra = []): array
    {
        $serialId = $extra['serial_id'] ?? null;
        if ($serialId === null) {
            $serialId = Serial::query()->where('resource_id', $resource->id)->value('id');
            $serialId = $serialId ? (int)$serialId : null;
        }

        $detailTemplate = (string)($extra['detail_template'] ?? '');
        if ($detailTemplate === '') {
            $detailTemplate = $this->resolveDetailTemplate($resource);
        }

        return [
            'id' => (int)$resource->id,
            'resource_no' => $resource->resource_no,
            'title' => $resource->title,
            'slug' => $resource->slug,
            'content_type' => $resource->content_type,
            'detail_template' => $detailTemplate,
            'primary_category_id' => (int)$resource->primary_category_id,
            'access_type' => $resource->access_type,
            'price' => (float)$resource->price,
            'status' => (int)$resource->status,
            'serial_id' => $serialId,
            'published_at' => $this->formatDatetime($resource->published_at),
            'created_at' => $this->formatDatetime($resource->created_at),
        ];
    }
}

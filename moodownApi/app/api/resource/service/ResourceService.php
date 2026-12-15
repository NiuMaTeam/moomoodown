<?php

namespace app\api\resource\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Resource;
use app\common\model\ResourceDownloadLink;
use app\common\model\ResourceDownloadLog;
use app\common\model\ResourceFavorite;
use app\common\model\ResourceFileDirectory;
use app\common\model\SerialChapter;
use app\common\model\SerialChapterContent;
use app\common\model\UserChapterEntitlement;
use app\common\model\UserResourceEntitlement;
use app\common\model\ResourceFileRelation;
use app\common\model\ResourceLike;
use app\common\model\ResourceShare;
use app\common\model\ResourceStatistic;
use app\common\model\ResourceView;
use app\common\service\ConfigService;
use app\common\service\ResourcePricingService;
use support\Db;
use support\Request;

class ResourceService extends BasicService
{
    /**
     * @return array{items:list<array>,pagination:array}
     */
    public function listResources(array $filters, int $page, int $pageSize): array
    {
        $query = ApiPresenter::publishedResourceQuery()
            ->with(ApiPresenter::resourceCardWith());

        $keyword = trim((string)($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $like = '%' . addcslashes($keyword, '%_\\') . '%';
                $q->where(function ($textQuery) use ($like, $keyword) {
                    $textQuery->where('title', 'like', $like)
                        ->orWhereRaw("LOCATE(HEX(?), HEX(COALESCE(`title`, ''))) > 0", [$keyword]);
                })->orWhere(function ($textQuery) use ($like, $keyword) {
                    $textQuery->where('subtitle', 'like', $like)
                        ->orWhereRaw("LOCATE(HEX(?), HEX(COALESCE(`subtitle`, ''))) > 0", [$keyword]);
                })->orWhere(function ($textQuery) use ($like, $keyword) {
                    $textQuery->where('summary', 'like', $like)
                        ->orWhereRaw("LOCATE(HEX(?), HEX(COALESCE(`summary`, ''))) > 0", [$keyword]);
                })
                    ->orWhereHas('tags', fn ($tagQuery) => $tagQuery
                        ->where('status', 1)
                        ->where('name', 'like', $like));
            });
        }

        if (!empty($filters['content_type'])) {
            $query->where('content_type', (string)$filters['content_type']);
        }

        if (!empty($filters['primary_category_id'])) {
            $query->where('primary_category_id', (int)$filters['primary_category_id']);
        }

        if (isset($filters['featured']) && (int)$filters['featured'] === 1) {
            $query->where('is_featured', 1);
        }

        $sort = (string)($filters['sort'] ?? 'latest');
        // A pinned resource must remain ahead of the selected secondary sort.
        $query->orderByDesc('is_top');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('published_at')->orderBy('id');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id');
                break;
            case 'price_asc':
                $query->orderBy('price')->orderByDesc('id');
                break;
            case 'price_desc':
                $query->orderByDesc('price')->orderByDesc('id');
                break;
            default:
                $query->orderByDesc('published_at')->orderByDesc('id');
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $resource) {
            $items[] = ApiPresenter::resourceCard($resource);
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

    /**
     * @return array<string, mixed>
     */
    public function detail(int $id, ?int $userId = null): array
    {
        $resource = $this->requirePublished($id, [
            'coverFile:id,url,path,original_name,file_type,extension',
            'bannerFile:id,url,path,original_name,file_type,extension',
            'primaryCategory:id,name,slug,content_type',
            'primaryCategory.categoryDisplayConfig',
            'tags:id,name,slug,color',
            'resourceContent',
            'serial',
            'resourceDownloadLinks' => fn ($q) => $q->where('status', 1)->orderBy('sort')->orderBy('id'),
            'resourceImages' => fn ($q) => $q->where('image_type', 'gallery')->orderBy('sort')->orderBy('id'),
            'resourceImages.file:id,url,path,original_name,file_type,extension',
            'resourceStatistic',
            'user.avatarFile:id,url,path,original_name,file_type,extension',
            'user.profileBannerFile:id,url,path,original_name,file_type,extension',
        ]);

        $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
        $categoryPayload = ApiPresenter::formatResourceCategory(
            $resource->relationLoaded('primaryCategory') ? $resource->primaryCategory : null
        );
        // 详情模板：资源覆盖 > 分类装修 > content_type
        $detailTemplate = (string)(
            $extra['detail_template']
            ?? $categoryPayload['detail_template']
            ?? $resource->content_type
            ?? 'marketplace'
        );
        $content = $resource->resourceContent;
        $serial = $resource->serial;

        $gallery = [];
        foreach ($resource->resourceImages ?? [] as $image) {
            $stub = ApiPresenter::fileStub($image->file);
            if ($stub) {
                $gallery[] = $stub;
            }
        }

        $downloadMeta = [];
        foreach ($resource->resourceDownloadLinks ?? [] as $link) {
            if (!$this->linkIsUsable($link)) {
                continue;
            }
            $downloadMeta[] = [
                'id' => (int)$link->id,
                'provider' => (string)$link->provider,
                'name' => (string)$link->name,
                'sort' => (int)$link->sort,
                // 故意不返回 url / access_code / decompression_password
            ];
        }

        $card = ApiPresenter::resourceCard($resource);
        $publisherUser = $resource->user;
        $publisherName = $publisherUser
            ? (string)($publisherUser->nickname ?: $publisherUser->username)
            : (new ConfigService())->getString('site.name', '平台');
        $publisherAvatar = $publisherUser?->avatarFile
            ? ApiPresenter::fileStub($publisherUser->avatarFile)
            : null;
        $publisherResourceCount = $publisherUser
            ? Resource::query()->where('user_id', (int)$publisherUser->id)->where('status', 2)->count()
            : Resource::query()->whereNull('user_id')->where('status', 2)->count();
        $publisherRecentResources = $publisherUser
            ? Resource::query()
                ->where('user_id', (int)$publisherUser->id)
                ->where('status', 2)
                ->where('id', '<>', (int)$resource->id)
                ->with(ApiPresenter::resourceCardWith())
                ->orderByDesc('published_at')->orderByDesc('id')->limit(6)->get()
                ->map(static fn (Resource $entry) => ApiPresenter::resourceCard($entry))->values()->all()
            : [];

        return array_merge($card, [
            'detail_template' => $detailTemplate,
            'banner' => ApiPresenter::fileStub($resource->bannerFile),
            'publisher' => array_merge($card['publisher'] ?? [], [
                'id' => $publisherUser ? (int)$publisherUser->id : null,
                'name' => $publisherName,
                'avatar_url' => $publisherAvatar['url'] ?? '',
                'resource_count' => $publisherResourceCount,
                'recent_resources' => $publisherRecentResources,
                'is_platform' => $publisherUser === null,
            ]),
            'gallery' => $gallery,
            'content' => [
                'editor_type' => (string)($content?->editor_type ?: 'html'),
                'content' => (string)($content?->content ?? ''),
                'installation' => (string)($content?->installation ?? ''),
                'usage_instructions' => (string)($content?->usage_instructions ?? ''),
                'system_requirements' => (string)($content?->system_requirements ?? ''),
                'changelog' => (string)($content?->changelog ?? ''),
                'purchase_notice' => (string)($content?->purchase_notice ?? ''),
                'download_notice' => (string)($content?->download_notice ?? ''),
                'content_blocks' => $this->publicContentBlocks($content?->content_blocks ?? []),
            ],
            'allow_comment' => (new ConfigService())->getBool('comment.enabled', true) ? (int)$resource->allow_comment : 0,
            'allow_preview' => (int)$resource->allow_preview,
            'view_count' => (int)($resource->resourceStatistic?->view_count ?? 0),
            'like_count' => (int)($resource->resourceStatistic?->like_count ?? 0),
            'favorite_count' => (int)($resource->resourceStatistic?->favorite_count ?? 0),
            'share_count' => (int)($resource->resourceStatistic?->share_count ?? 0),
            'download_count' => (int)($resource->resourceStatistic?->download_count ?? 0),
            'comment_count' => (int)($resource->resourceStatistic?->comment_count ?? 0),
            'liked' => $userId
                ? ResourceLike::query()->where('resource_id', (int)$resource->id)->where('user_id', $userId)->exists()
                : false,
            'favorited' => $userId
                ? ResourceFavorite::query()->where('resource_id', (int)$resource->id)->where('user_id', $userId)->exists()
                : false,
            'version_name' => (string)($resource->version_name ?? ''),
            'language' => (string)($resource->language ?? ''),
            'platform' => (string)($resource->platform ?? ''),
            'runtime_environment' => (string)($resource->runtime_environment ?? ''),
            'file_size' => (int)$resource->file_size,
            'seo_title' => (string)($resource->seo_title ?? ''),
            'seo_keywords' => (string)($resource->seo_keywords ?? ''),
            'seo_description' => (string)($resource->seo_description ?? ''),
            'reader_mode' => (string)($extra['reader_mode'] ?? $categoryPayload['reader_mode'] ?? ''),
            'content_mode' => (string)($extra['content_mode'] ?? $categoryPayload['content_mode'] ?? ''),
            'category' => $categoryPayload,
            'download_links' => $downloadMeta,
            'download_links_count' => count($downloadMeta),
            'file_tree' => $this->buildFileTree((int)$resource->id),
            'serial' => $serial ? [
                'id' => (int)$serial->id,
                'serial_type' => (string)$serial->serial_type,
                'serial_status' => (string)$serial->serial_status,
                'author' => (string)($serial->author ?? ''),
                'artist' => (string)($serial->artist ?? ''),
                'director' => (string)($serial->director ?? ''),
                'studio' => (string)($serial->studio ?? ''),
                'region' => (string)($serial->region ?? ''),
                'language' => (string)($serial->language ?? ''),
                'total_chapters' => (int)$serial->total_chapters,
                'latest_chapter_title' => (string)($serial->latest_chapter_title ?? ''),
                'latest_updated_at' => ApiPresenter::formatDatetime($serial->latest_updated_at),
            ] : null,
            'access_hint' => $this->accessHint((string)$resource->access_type, (int)$resource->allow_download),
        ]);
    }

    /**
     * @return array{serial:array|null,chapters:list<array>}
     */
    public function chapters(int $resourceId): array
    {
        $resource = $this->requirePublished($resourceId, ['serial']);
        $serial = $resource->serial;
        if (!$serial) {
            return [
                'serial' => null,
                'chapters' => [],
            ];
        }

        $chapters = SerialChapter::query()
            ->where('serial_id', (int)$serial->id)
            ->where('status', 2)
            ->orderBy('sort')
            ->orderBy('chapter_no')
            ->orderBy('id')
            ->get([
                'id', 'serial_id', 'chapter_no', 'title', 'subtitle', 'summary',
                'access_type', 'price', 'points_price', 'word_count', 'image_count',
                'duration', 'is_preview', 'sort', 'published_at',
            ]);

        $list = [];
        foreach ($chapters as $chapter) {
            $list[] = [
                'id' => (int)$chapter->id,
                'chapter_no' => (float)$chapter->chapter_no,
                'title' => (string)$chapter->title,
                'subtitle' => (string)($chapter->subtitle ?? ''),
                'summary' => (string)($chapter->summary ?? ''),
                'access_type' => (string)$chapter->access_type,
                'price' => (float)$chapter->price,
                'points_price' => (int)$chapter->points_price,
                'word_count' => (int)$chapter->word_count,
                'image_count' => (int)$chapter->image_count,
                'duration' => (int)$chapter->duration,
                'is_preview' => (int)$chapter->is_preview,
                'sort' => (int)$chapter->sort,
                'published_at' => ApiPresenter::formatDatetime($chapter->published_at),
            ];
        }

        return [
            'serial' => [
                'id' => (int)$serial->id,
                'serial_type' => (string)$serial->serial_type,
                'serial_status' => (string)$serial->serial_status,
                'total_chapters' => (int)$serial->total_chapters,
            ],
            'chapters' => $list,
        ];
    }

    public function chapter(int $chapterId, ?int $userId = null, bool $isMember = false): array
    {
        /** @var SerialChapter|null $chapter */
        $chapter = SerialChapter::query()
            ->with(['serial.resource.primaryCategory', 'chapterSerialChapterContent'])
            ->where('id', $chapterId)
            ->where('status', 2)
            ->first();
        $resource = $chapter?->serial?->resource;
        if (!$chapter || !$resource || (int)$resource->status !== 2) {
            throw new BusinessException('阅读内容不存在', 40401);
        }

        $accessType = (string)$chapter->access_type;
        $isPreview = (int)$chapter->is_preview === 1;
        $accessGranted = true;
        $accessCode = 0;
        $accessMessage = '';
        if (!$isPreview && $accessType !== 'free') {
            if ($userId === null) {
                $accessGranted = false;
                $accessCode = 40301;
                $accessMessage = '请先登录后阅读该章节';
            } elseif ($accessType === 'member' && !$isMember) {
                $accessGranted = false;
                $accessCode = 40303;
                $accessMessage = '该章节为会员专属，请开通会员后阅读';
            }
            if ($accessType === 'paid' && $userId !== null) {
                $hasEntitlement = UserChapterEntitlement::query()
                    ->where('user_id', $userId)
                    ->where('chapter_id', $chapter->id)
                    ->where('status', 1)
                    ->where(function ($query) {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', date('Y-m-d H:i:s'));
                    })
                    ->exists();
                if (!$hasEntitlement) {
                    $accessGranted = false;
                    $accessCode = 40302;
                    $accessMessage = '该章节需要购买后阅读';
                }
            }
        }

        $content = $chapter->chapterSerialChapterContent;
        $body = (string)($content?->content ?? '');
        $previousId = SerialChapter::query()->where('serial_id', $chapter->serial_id)->where('status', 2)
            ->where(function ($q) use ($chapter) {
                $q->where('sort', '<', $chapter->sort)
                    ->orWhere(fn ($x) => $x->where('sort', $chapter->sort)->where('id', '<', $chapter->id));
            })->orderByDesc('sort')->orderByDesc('id')->value('id');
        $nextId = SerialChapter::query()->where('serial_id', $chapter->serial_id)->where('status', 2)
            ->where(function ($q) use ($chapter) {
                $q->where('sort', '>', $chapter->sort)
                    ->orWhere(fn ($x) => $x->where('sort', $chapter->sort)->where('id', '>', $chapter->id));
            })->orderBy('sort')->orderBy('id')->value('id');

        return [
            'id' => (int)$chapter->id,
            'resource_id' => (int)$resource->id,
            'chapter_no' => (float)$chapter->chapter_no,
            'title' => (string)$chapter->title,
            'subtitle' => (string)($chapter->subtitle ?? ''),
            'content' => $accessGranted ? $body : '',
            'editor_type' => (string)($content?->editor_type ?? 'text'),
            'word_count' => (int)$chapter->word_count,
            'access_type' => (string)$chapter->access_type,
            'price' => (float)$chapter->price,
            'points_price' => (int)$chapter->points_price,
            'is_preview' => (int)$chapter->is_preview,
            'access_granted' => $accessGranted,
            'access_code' => $accessCode,
            'access_message' => $accessMessage,
            'previous_id' => $previousId ? (int)$previousId : null,
            'next_id' => $nextId ? (int)$nextId : null,
            'resource' => [
                'id' => (int)$resource->id,
                'title' => (string)$resource->title,
                'category_slug' => (string)($resource->primaryCategory?->slug ?? ''),
                'reader_mode' => (string)($resource->extra_data['reader_mode'] ?? 'novel'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function access(int $resourceId, ?int $userId, bool $isMember): array
    {
        $resource = $this->requirePublished($resourceId);
        $downloadPolicy = $this->downloadPolicy($resource);
        $decision = (int)$resource->allow_download === 1
            ? $this->resolveDownloadDecision($resource, $userId, $isMember)
            : $this->resolveContentDecision($resource, $userId, $isMember);
        $resourceEntitlement = $userId ? $this->activeResourceEntitlement((int)$resource->id, $userId) : null;
        $paidAccess = (string)$resource->access_type === 'paid' || $downloadPolicy['enabled'];
        $pricing = null;
        if ($userId && (string)$resource->access_type === 'paid') {
            try { $pricing = (new ResourcePricingService())->quote($resource, $userId); } catch (BusinessException) {}
        }

        return [
            'resource_id' => (int)$resource->id,
            'access_type' => (string)$resource->access_type,
            'allow_download' => (int)$resource->allow_download,
            'logged_in' => $userId !== null,
            'is_member' => $isMember,
            'can_view' => (int)$resource->allow_download !== 1 ? $decision['allowed'] : true,
            'can_download' => (int)$resource->allow_download === 1 && $decision['allowed'],
            'has_entitlement' => $resourceEntitlement instanceof UserResourceEntitlement,
            'need_login' => $decision['code'] === 40301 || ($paidAccess && !$userId),
            'need_purchase' => $paidAccess && $userId !== null && !$resourceEntitlement,
            'need_membership' => $decision['code'] === 40303,
            'need_password' => $decision['code'] === 40304,
            'code' => $decision['code'],
            'message' => $decision['message'],
            'price' => (float)$resource->price,
            'points_price' => (int)$resource->points_price,
            'pricing' => $pricing,
            'download_policy' => array_merge($downloadPolicy, [
                'points_available' => $downloadPolicy['enabled'] && $userId !== null && $downloadPolicy['vip_points_enabled'],
                'cash_available' => $downloadPolicy['enabled'] && ($userId === null || $downloadPolicy['vip_cash_allowed']),
            ]),
        ];
    }

    /**
     * @return array{links:list<array>,resource_id:int}
     */
    public function issueDownloadLinks(int $resourceId, ?int $userId, bool $isMember, Request $request, string $accessPassword = ''): array
    {
        $resource = $this->requirePublished($resourceId, [
            'resourceDownloadLinks' => fn ($q) => $q->where('status', 1)->orderBy('sort')->orderBy('id'),
            'resourceImages.file:id,url,path,original_name,file_type,extension',
            'coverFile:id,url,path,original_name,file_type,extension',
        ]);

        $decision = $this->resolveDownloadDecision($resource, $userId, $isMember, $accessPassword);
        if (!$decision['allowed']) {
            $this->writeDownloadLog($resource, $userId, null, 2, $decision['message'], $request, $decision['entitlement']);
            throw new BusinessException($decision['message'], $decision['code']);
        }

        $links = [];
        foreach ($resource->resourceDownloadLinks ?? [] as $link) {
            if (!$this->linkIsUsable($link)) {
                continue;
            }
            $links[] = [
                'id' => (int)$link->id,
                'provider' => (string)$link->provider,
                'name' => (string)$link->name,
                'url' => (string)$link->url,
                'access_code' => (string)($link->access_code ?? ''),
                'decompression_password' => (string)($link->decompression_password ?? ''),
                'expired_at' => ApiPresenter::formatDatetime($link->expired_at),
            ];
            $this->writeDownloadLog($resource, $userId, (int)$link->id, 1, '', $request, $decision['entitlement']);
            $link->download_count = (int)$link->download_count + 1;
            $link->save();
        }

        // 画廊资源的原图本身就是下载内容，不要求管理员重复填写外链。
        if ($links === [] && (string)$resource->content_type === 'gallery') {
            $files = [];
            foreach ($resource->resourceImages ?? [] as $image) {
                if ($image->file) $files[(int)$image->file->id] = $image->file;
            }
            if ($files === [] && $resource->coverFile) {
                $files[(int)$resource->coverFile->id] = $resource->coverFile;
            }
            foreach ($files as $file) {
                $stub = ApiPresenter::fileStub($file);
                if (!$stub || trim((string)($stub['url'] ?? '')) === '') continue;
                $links[] = [
                    'id' => 'file-' . (int)$file->id,
                    'provider' => 'direct',
                    'name' => (string)($file->original_name ?: ('原图-' . $file->id)),
                    'url' => (string)$stub['url'],
                    'access_code' => '',
                    'decompression_password' => '',
                    'expired_at' => null,
                ];
                $this->writeDownloadLog($resource, $userId, null, 1, '', $request, $decision['entitlement']);
            }
        }

        if ($links === []) {
            $this->writeDownloadLog($resource, $userId, null, 3, '暂无可用下载链接', $request, $decision['entitlement']);
            throw new BusinessException('暂无可用下载链接', 40421);
        }

        return [
            'resource_id' => (int)$resource->id,
            'links' => $links,
        ];
    }

    /**
     * @param list<string|\Closure> $with
     */
    protected function requirePublished(int $id, array $with = []): Resource
    {
        $query = ApiPresenter::publishedResourceQuery();
        if ($with !== []) {
            $query->with($with);
        }
        /** @var Resource|null $resource */
        $resource = $query->find($id);
        if (!$resource) {
            throw new BusinessException('资源不存在或未发布', 40443);
        }

        return $resource;
    }

    /**
     * @return array{allowed:bool,code:int,message:string,entitlement:?UserResourceEntitlement}
     */
    protected function resolveDownloadDecision(Resource $resource, ?int $userId, bool $isMember, string $accessPassword = ''): array
    {
        if ((int)$resource->allow_download !== 1) {
            return ['allowed' => false, 'code' => 40310, 'message' => '该资源不允许下载', 'entitlement' => null];
        }

        $accessType = (string)$resource->access_type;
        $policy = $this->downloadPolicy($resource);
        if ($policy['enabled']) {
            if ($userId === null) return ['allowed'=>false,'code'=>40301,'message'=>'登录后可购买下载','entitlement'=>null];
            $entitlement = $this->activeResourceEntitlement((int)$resource->id, $userId);
            if ($entitlement) return ['allowed'=>true,'code'=>0,'message'=>'ok','entitlement'=>$entitlement];
            if ($policy['vip_points_enabled']) return ['allowed'=>false,'code'=>40302,'message'=>'可使用 '.$policy['vip_points_price'].' 积分兑换下载','entitlement'=>null];
            return ['allowed'=>false,'code'=>40302,'message'=>'购买后可获取下载链接','entitlement'=>null];
        }
        if ($accessType === 'free') {
            return ['allowed' => true, 'code' => 0, 'message' => 'ok', 'entitlement' => null];
        }

        if ($accessType === 'password') {
            $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
            $expected = (string)($extra['access_password'] ?? '');
            if ($expected !== '' && $accessPassword !== '' && hash_equals($expected, $accessPassword)) {
                return ['allowed' => true, 'code' => 0, 'message' => '密码验证成功', 'entitlement' => null];
            }
            return ['allowed' => false, 'code' => 40304, 'message' => '请先验证访问密码', 'entitlement' => null];
        }

        if ($userId === null) {
            return ['allowed' => false, 'code' => 40301, 'message' => '请先登录', 'entitlement' => null];
        }

        if ($accessType === 'paid') {
            $entitlement = $this->activeResourceEntitlement((int)$resource->id, $userId);
            if ($entitlement) {
                return ['allowed' => true, 'code' => 0, 'message' => 'ok', 'entitlement' => $entitlement];
            }
            return ['allowed' => false, 'code' => 40302, 'message' => '请先购买该资源', 'entitlement' => null];
        }

        if ($accessType === 'member') {
            if (!$isMember) {
                return ['allowed' => false, 'code' => 40303, 'message' => '需要会员才能下载', 'entitlement' => null];
            }
            return ['allowed' => true, 'code' => 0, 'message' => 'ok', 'entitlement' => null];
        }

        return ['allowed' => false, 'code' => 40310, 'message' => '当前无法下载', 'entitlement' => null];
    }

    /** 正文解锁与文件下载是两种权限；禁止下载不能阻止付费/会员正文。 */
    protected function resolveContentDecision(Resource $resource, ?int $userId, bool $isMember): array
    {
        $accessType = (string)$resource->access_type;
        if ($accessType === 'free') return ['allowed'=>true,'code'=>0,'message'=>'可阅读全文','entitlement'=>null];
        if ($userId === null) return ['allowed'=>false,'code'=>40301,'message'=>'登录后可解锁全文','entitlement'=>null];
        $entitlement = $this->activeResourceEntitlement((int)$resource->id, $userId);
        if ($entitlement) return ['allowed'=>true,'code'=>0,'message'=>'已解锁全文','entitlement'=>$entitlement];
        if ($accessType === 'paid') return ['allowed'=>false,'code'=>40302,'message'=>'购买后可阅读全文','entitlement'=>null];
        if ($accessType === 'member') {
            return $isMember
                ? ['allowed'=>true,'code'=>0,'message'=>'会员可阅读全文','entitlement'=>null]
                : ['allowed'=>false,'code'=>40303,'message'=>'开通会员后可阅读全文','entitlement'=>null];
        }
        if ($accessType === 'password') return ['allowed'=>false,'code'=>40304,'message'=>'验证密码后可阅读全文','entitlement'=>null];
        return ['allowed'=>false,'code'=>40310,'message'=>'当前内容暂不可访问','entitlement'=>null];
    }

    /** @return array{enabled:bool,cash_enabled:bool,cash_price:float,vip_points_enabled:bool,vip_points_price:int,vip_cash_allowed:bool} */
    protected function downloadPolicy(Resource $resource): array
    {
        $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
        $raw = is_array($extra['download_policy'] ?? null) ? $extra['download_policy'] : [];
        return [
            'enabled' => !empty($raw['enabled']),
            'cash_enabled' => !empty($raw['cash_enabled']) && (float)$resource->price > 0,
            'cash_price' => (float)$resource->price,
            'vip_points_enabled' => !empty($raw['vip_points_enabled']) && (int)$resource->points_price > 0,
            'vip_points_price' => (int)$resource->points_price,
            'vip_cash_allowed' => !empty($raw['vip_cash_allowed']),
        ];
    }

    protected function activeResourceEntitlement(int $resourceId, int $userId): ?UserResourceEntitlement
    {
        $now = date('Y-m-d H:i:s');

        return UserResourceEntitlement::query()
            ->where('resource_id', $resourceId)
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($query) use ($now) {
                $query->whereNull('started_at')->orWhere('started_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->latest('id')
            ->first();
    }

    /** @return list<array<string,mixed>> */
    protected function publicContentBlocks(array $blocks): array
    {
        $result = [];
        foreach (array_values($blocks) as $index => $block) {
            if (!is_array($block)) continue;
            if (($block['type'] ?? '') !== 'hidden') {
                $result[] = $block;
                continue;
            }
            $preview = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)($block['content'] ?? ''))));
            $result[] = [
                'id' => (string)($block['id'] ?? 'hidden-'.$index),
                'type' => 'hidden',
                'title' => (string)($block['title'] ?? '付费内容'),
                'access_type' => (string)($block['access_type'] ?? 'purchase'),
                // Only expose a short teaser. Full content remains behind hiddenContent().
                'preview' => mb_substr($preview, 0, 140),
                'locked' => true,
            ];
        }
        return $result;
    }

    /** @return array<string,mixed> */
    public function hiddenContent(int $resourceId, string $blockId, int $userId, bool $isMember): array
    {
        $resource = $this->requirePublished($resourceId, ['resourceContent']);
        $blocks = is_array($resource->resourceContent?->content_blocks) ? $resource->resourceContent->content_blocks : [];
        foreach (array_values($blocks) as $index => $block) {
            if (!is_array($block) || ($block['type'] ?? '') !== 'hidden') continue;
            $id = (string)($block['id'] ?? 'hidden-'.$index);
            if (!hash_equals($id, $blockId)) continue;
            $accessType = (string)($block['access_type'] ?? 'purchase');
            $allowed = $accessType === 'free'
                || ($accessType === 'member' && $isMember)
                || ($accessType === 'purchase' && $this->activeResourceEntitlement($resourceId, $userId));
            if (!$allowed) {
                $code = $accessType === 'member' ? 40303 : 40302;
                throw new BusinessException($accessType === 'member' ? '需要会员才能查看' : '购买后才能查看隐藏内容', $code);
            }
            return ['id'=>$id,'title'=>(string)($block['title'] ?? ''),'content'=>(string)($block['content'] ?? ''),'locked'=>false];
        }
        throw new BusinessException('隐藏内容不存在', 40444);
    }

    protected function linkIsUsable(ResourceDownloadLink $link): bool
    {
        if ((int)$link->status !== 1) {
            return false;
        }
        if (trim((string)$link->url) === '') {
            return false;
        }
        if ($link->expired_at) {
            $ts = strtotime((string)$link->expired_at);
            if ($ts !== false && $ts < time()) {
                return false;
            }
        }

        return true;
    }

    protected function accessHint(string $accessType, int $allowDownload): array
    {
        if ($allowDownload !== 1) {
            return match ($accessType) {
                'paid' => ['code' => 40302, 'message' => '购买后可阅读全文'],
                'member' => ['code' => 40303, 'message' => '会员可阅读全文'],
                'password' => ['code' => 40304, 'message' => '验证密码后可阅读全文'],
                default => ['code' => 0, 'message' => '可阅读全文'],
            };
        }

        return match ($accessType) {
            'free' => ['code' => 0, 'message' => '免费下载'],
            'paid' => ['code' => 40302, 'message' => '购买后可下载'],
            'member' => ['code' => 40303, 'message' => '会员可下载'],
            'password' => ['code' => 40304, 'message' => '输入密码后可下载'],
            default => ['code' => 40310, 'message' => '暂不可下载'],
        };
    }

    /**
     * 前台详情：压缩包解析后的目录树（来自 resource_file_directories）
     *
     * @return array{tree:list<array>,file_count:int,dir_count:int}
     */
    protected function buildFileTree(int $resourceId): array
    {
        $relationId = ResourceFileRelation::query()
            ->where('resource_id', $resourceId)
            ->where('is_primary', 1)
            ->where('status', 1)
            ->orderByDesc('id')
            ->value('id');

        $query = ResourceFileDirectory::query()
            ->where('resource_id', $resourceId)
            ->where('is_hidden', 0)
            ->orderBy('depth')
            ->orderBy('sort')
            ->orderBy('id');

        if ($relationId) {
            $query->where('resource_file_id', (int)$relationId);
        }

        $rows = $query->get([
            'id', 'parent_id', 'node_type', 'name', 'extension', 'file_size', 'depth', 'sort',
        ]);

        // 主包下无目录时，回退到该资源全部可见节点
        if ($rows->isEmpty() && $relationId) {
            $rows = ResourceFileDirectory::query()
                ->where('resource_id', $resourceId)
                ->where('is_hidden', 0)
                ->orderBy('depth')
                ->orderBy('sort')
                ->orderBy('id')
                ->get([
                    'id', 'parent_id', 'node_type', 'name', 'extension', 'file_size', 'depth', 'sort',
                ]);
        }

        if ($rows->isEmpty()) {
            return [
                'tree' => [],
                'file_count' => 0,
                'dir_count' => 0,
            ];
        }

        $fileCount = 0;
        $dirCount = 0;
        /** @var array<int, array<string, mixed>> $nodes */
        $nodes = [];
        foreach ($rows as $row) {
            $isDir = (string)$row->node_type === 'directory';
            if ($isDir) {
                $dirCount++;
            } else {
                $fileCount++;
            }
            $nodes[(int)$row->id] = [
                'id' => (int)$row->id,
                'name' => (string)$row->name,
                'type' => $this->mapFileTreeNodeType((string)$row->node_type, (string)($row->extension ?? '')),
                'extension' => (string)($row->extension ?? ''),
                'file_size' => (int)($row->file_size ?? 0),
                'children' => [],
                'parent_id' => $row->parent_id ? (int)$row->parent_id : null,
            ];
        }

        $tree = [];
        foreach ($nodes as $id => $node) {
            $parentId = $node['parent_id'];
            unset($nodes[$id]['parent_id']);
            if ($parentId && isset($nodes[$parentId])) {
                $nodes[$parentId]['children'][] = &$nodes[$id];
            } else {
                $tree[] = &$nodes[$id];
            }
        }
        unset($node);

        // 断开引用，避免后续排序污染
        $tree = json_decode(json_encode($tree), true) ?: [];

        $sortRecursive = function (array &$list) use (&$sortRecursive): void {
            usort($list, static function ($a, $b) {
                $aDir = ($a['type'] ?? '') === 'folder' ? 0 : 1;
                $bDir = ($b['type'] ?? '') === 'folder' ? 0 : 1;
                if ($aDir !== $bDir) {
                    return $aDir <=> $bDir;
                }
                return strnatcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
            });
            foreach ($list as &$child) {
                if (!empty($child['children'])) {
                    $sortRecursive($child['children']);
                } else {
                    unset($child['children']);
                }
            }
            unset($child);
        };
        $sortRecursive($tree);

        return [
            'tree' => $tree,
            'file_count' => $fileCount,
            'dir_count' => $dirCount,
        ];
    }

    protected function mapFileTreeNodeType(string $nodeType, string $extension): string
    {
        if ($nodeType === 'directory') {
            return 'folder';
        }
        $ext = strtolower(ltrim($extension, '.'));
        $codeExt = [
            'js', 'ts', 'jsx', 'tsx', 'vue', 'php', 'py', 'java', 'go', 'rs', 'c', 'cpp', 'h',
            'css', 'scss', 'less', 'html', 'htm', 'json', 'xml', 'yml', 'yaml', 'sql', 'sh', 'bat',
        ];
        return in_array($ext, $codeExt, true) ? 'code' : 'file';
    }

    /**
     * 记录浏览：同一用户/游客每天只计一次
     *
     * @return array{view_count:int,unique_view_count:int,counted:bool}
     */
    public function recordView(int $resourceId, ?int $userId, string $visitorKey, Request $request): array
    {
        $this->requirePublished($resourceId);
        $visitorKey = substr(trim($visitorKey), 0, 64);
        if ($userId === null && $visitorKey === '') {
            throw new BusinessException('缺少访客标识', 42270);
        }

        $viewDate = date('Y-m-d');
        $existsQuery = ResourceView::query()
            ->where('resource_id', $resourceId)
            ->where('view_date', $viewDate);

        if ($userId !== null) {
            $existsQuery->where('user_id', $userId);
        } else {
            $existsQuery->whereNull('user_id')->where('visitor_key', $visitorKey);
        }

        if ($existsQuery->exists()) {
            $stat = $this->ensureStatistic($resourceId);
            return [
                'view_count' => (int)$stat->view_count,
                'unique_view_count' => (int)$stat->unique_view_count,
                'counted' => false,
            ];
        }

        return Db::transaction(function () use ($resourceId, $userId, $visitorKey, $viewDate, $request) {
            ResourceView::query()->create([
                'user_id' => $userId,
                'resource_id' => $resourceId,
                'visitor_key' => $userId ? null : $visitorKey,
                'ip_address' => (string)$request->getRealIp(),
                'user_agent' => substr((string)$request->header('user-agent', ''), 0, 500),
                'referer' => substr((string)$request->header('referer', ''), 0, 500),
                'view_date' => $viewDate,
            ]);

            $stat = $this->ensureStatistic($resourceId);
            ResourceStatistic::query()->where('id', (int)$stat->id)->increment('view_count');
            ResourceStatistic::query()->where('id', (int)$stat->id)->increment('unique_view_count');
            $fresh = ResourceStatistic::query()->find((int)$stat->id);

            return [
                'view_count' => (int)($fresh?->view_count ?? 0),
                'unique_view_count' => (int)($fresh?->unique_view_count ?? 0),
                'counted' => true,
            ];
        });
    }

    /**
     * @return array{liked:bool,like_count:int}
     */
    public function toggleLike(int $resourceId, int $userId): array
    {
        $this->requirePublished($resourceId);

        return Db::transaction(function () use ($resourceId, $userId) {
            /** @var ResourceLike|null $existing */
            $existing = ResourceLike::query()
                ->where('resource_id', $resourceId)
                ->where('user_id', $userId)
                ->first();

            $stat = $this->ensureStatistic($resourceId);

            if ($existing) {
                $existing->delete();
                ResourceStatistic::query()
                    ->where('id', (int)$stat->id)
                    ->where('like_count', '>', 0)
                    ->decrement('like_count');
                $liked = false;
            } else {
                ResourceLike::query()->create([
                    'resource_id' => $resourceId,
                    'user_id' => $userId,
                ]);
                ResourceStatistic::query()->where('id', (int)$stat->id)->increment('like_count');
                $liked = true;
            }

            $fresh = ResourceStatistic::query()->find((int)$stat->id);

            return [
                'liked' => $liked,
                'like_count' => (int)($fresh?->like_count ?? 0),
            ];
        });
    }

    /**
     * 记录分享：复制链接 / 复制海报 / 下载海报成功后调用。
     * 同一用户或同一 IP 对同一资源 30 秒内只计 1 次。
     *
     * @param 'link'|'poster_copy'|'poster_download'|'qrcode'|string $channel
     * @return array{share_count:int,counted:bool}
     */
    public function recordShare(int $resourceId, ?int $userId, string $channel, Request $request): array
    {
        $this->requirePublished($resourceId);

        $allowed = ['link', 'poster_copy', 'poster_download', 'qrcode', 'share'];
        $channel = strtolower(trim($channel));
        if (!in_array($channel, $allowed, true)) {
            $channel = 'share';
        }

        $ip = (string)$request->getRealIp();
        $since = date('Y-m-d H:i:s', time() - 30);

        $recent = ResourceShare::query()
            ->where('resource_id', $resourceId)
            ->where('created_at', '>=', $since)
            ->where(function ($q) use ($userId, $ip) {
                if ($userId) {
                    $q->where('user_id', $userId);
                } else {
                    $q->whereNull('user_id')->where('ip_address', $ip);
                }
            })
            ->exists();

        $stat = $this->ensureStatistic($resourceId);
        if ($recent) {
            return [
                'share_count' => (int)$stat->share_count,
                'counted' => false,
            ];
        }

        return Db::transaction(function () use ($resourceId, $userId, $channel, $ip, $stat) {
            ResourceShare::query()->create([
                'user_id' => $userId,
                'resource_id' => $resourceId,
                'channel' => $channel,
                'ip_address' => substr($ip, 0, 45),
            ]);

            ResourceStatistic::query()->where('id', (int)$stat->id)->increment('share_count');
            $fresh = ResourceStatistic::query()->find((int)$stat->id);

            return [
                'share_count' => (int)($fresh?->share_count ?? 0),
                'counted' => true,
            ];
        });
    }

    /**
     * @return array{favorited:bool,favorite_count:int}
     */
    public function toggleFavorite(int $resourceId, int $userId): array
    {
        $this->requirePublished($resourceId);

        return Db::transaction(function () use ($resourceId, $userId) {
            /** @var ResourceFavorite|null $existing */
            $existing = ResourceFavorite::query()
                ->where('resource_id', $resourceId)
                ->where('user_id', $userId)
                ->first();

            $stat = $this->ensureStatistic($resourceId);

            if ($existing) {
                $existing->delete();
                ResourceStatistic::query()
                    ->where('id', (int)$stat->id)
                    ->where('favorite_count', '>', 0)
                    ->decrement('favorite_count');
                $favorited = false;
            } else {
                ResourceFavorite::query()->create([
                    'resource_id' => $resourceId,
                    'user_id' => $userId,
                    'folder_name' => '默认收藏夹',
                ]);
                ResourceStatistic::query()->where('id', (int)$stat->id)->increment('favorite_count');
                $favorited = true;
            }

            $fresh = ResourceStatistic::query()->find((int)$stat->id);

            return [
                'favorited' => $favorited,
                'favorite_count' => (int)($fresh?->favorite_count ?? 0),
            ];
        });
    }

    protected function ensureStatistic(int $resourceId): ResourceStatistic
    {
        return ResourceStatistic::query()->firstOrCreate(
            ['resource_id' => $resourceId],
            [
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
            ]
        );
    }

    protected function writeDownloadLog(
        Resource $resource,
        ?int $userId,
        ?int $linkId,
        int $status,
        string $failureReason,
        Request $request,
        ?UserResourceEntitlement $entitlement = null
    ): void {
        ResourceDownloadLog::query()->create([
            'download_no' => 'DL' . date('ymdHis') . random_int(1000, 9999),
            'user_id' => $userId,
            'resource_id' => (int)$resource->id,
            'resource_version_id' => null,
            'entitlement_id' => $entitlement?->id,
            'resource_file_relation_id' => null,
            'download_link_id' => $linkId,
            'download_type' => 'external_link',
            'status' => $status,
            'failure_reason' => $failureReason,
            'ip_address' => $request->getRealIp(),
            'user_agent' => (string)$request->header('user-agent', ''),
            'referer' => (string)$request->header('referer', ''),
        ]);
    }
}

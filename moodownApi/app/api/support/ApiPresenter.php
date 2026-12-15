<?php

namespace app\api\support;

use app\common\model\Category;
use app\common\model\CategoryDisplayConfig;
use app\common\model\File;
use app\common\model\Resource;
use app\common\model\User;
use app\common\model\UserMembership;
use app\common\model\UserVerificationApplication;
use support\Request;

/**
 * C 端公共格式化与查询辅助
 */
final class ApiPresenter
{
    /** @var array<int, array{verified:bool,label:string,icon_url:string}> */
    private static array $verifiedUserCache = [];

    public static function userVerification(?User $user): array
    {
        if (!$user || !$user->id) return ['verified'=>false,'label'=>'','icon_url'=>''];
        $id = (int)$user->id;
        if (isset(self::$verifiedUserCache[$id])) return self::$verifiedUserCache[$id];
        $approved = UserVerificationApplication::query()->where('user_id',$id)->where('status','approved')->with('type.iconFile')->orderByDesc('reviewed_at')->orderByDesc('id')->first();
        if ($approved && $approved->type && (int)$approved->type->status === 1) {
            return self::$verifiedUserCache[$id] = ['verified'=>true,'label'=>(string)$approved->type->name,'icon_url'=>(string)($approved->type->iconFile?->url ?? '')];
        }
        return self::$verifiedUserCache[$id] = ['verified'=>false,'label'=>'','icon_url'=>''];
    }

    public static function userIsVerified(?User $user): bool
    {
        return self::userVerification($user)['verified'];
    }

    public static function userId(Request $request): ?int
    {
        $id = $request->user_id ?? null;
        return $id ? (int)$id : null;
    }

    /**
     * 强制登录路由专用：读取 ApiAuthMiddleware 已注入的 user_id。
     * 公开 / 可选登录接口请用 userId()。
     */
    public static function authId(Request $request): int
    {
        return (int) ($request->user_id ?? 0);
    }

    public static function user(Request $request): ?User
    {
        $user = $request->user ?? null;
        return $user instanceof User ? $user : null;
    }

    public static function isActiveMember(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        return UserMembership::query()
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->exists();
    }

    public static function fileStub(?File $file): ?array
    {
        if (!$file) {
            return null;
        }

        return [
            'id' => (int)$file->id,
            'url' => (string)($file->url ?? ''),
            'original_name' => (string)($file->original_name ?? ''),
            'file_type' => (string)($file->file_type ?? ''),
            'extension' => (string)($file->extension ?? ''),
        ];
    }

    public static function formatDatetime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string)$value;
    }

    /**
     * 列表卡片常用预加载
     *
     * @return list<string>
     */
    public static function resourceCardWith(): array
    {
        return [
            'coverFile:id,url,path,original_name,file_type,extension',
            'primaryCategory:id,name,slug',
            'tags:id,name,slug,color',
            'resourceImages:id,resource_id,file_id,image_type,sort',
            'resourceImages.file:id,url,path,original_name,file_type,extension',
            'serial:id,resource_id,serial_type,serial_status,author,total_chapters,latest_chapter_title,latest_updated_at',
            'resourceStatistic:id,resource_id,view_count,like_count,favorite_count,comment_count,download_count,purchase_count',
            'user:id,username,nickname,avatar_file_id,profile_banner_file_id,bio',
            'user.avatarFile:id,url,path,original_name,file_type,extension',
            'user.profileBannerFile:id,url,path,original_name,file_type,extension',
            'user.userGrowthAccount:id,user_id,level_id',
            'user.userGrowthAccount.level:id,level,name,icon_file_id,color',
            'user.userGrowthAccount.level.iconFile:id,url,path,original_name,file_type,extension',
            'user.userMembership:id,user_id,membership_level_id,status,expires_at',
            'user.userMembership.membershipLevel:id,name,code,icon_file_id,color',
            'user.userMembership.membershipLevel.iconFile:id,url,path,original_name,file_type,extension',
        ];
    }

    /**
     * 列表卡片
     *
     * @return array<string, mixed>
     */
    public static function resourceCard(Resource $resource): array
    {
        $extra = is_array($resource->extra_data) ? $resource->extra_data : [];
        $detailTemplate = (string)($extra['detail_template'] ?? $resource->content_type ?? 'marketplace');
        $category = $resource->relationLoaded('primaryCategory') ? $resource->primaryCategory : null;
        $cover = $resource->relationLoaded('coverFile')
            ? self::fileStub($resource->coverFile)
            : null;

        if (!$resource->relationLoaded('resourceStatistic')) {
            $resource->load('resourceStatistic:id,resource_id,view_count,like_count,favorite_count,comment_count,download_count,purchase_count');
        }
        $stat = $resource->resourceStatistic;
        $serial = $resource->relationLoaded('serial') ? $resource->serial : null;
        $tags = $resource->relationLoaded('tags') ? $resource->tags : collect();
        $attachments = $resource->relationLoaded('resourceImages')
            ? $resource->resourceImages
                ->filter(static fn ($image) => (string)$image->image_type === 'gallery' && $image->file)
                ->sortBy('sort')
                ->take(6)
                ->map(static fn ($image) => self::fileStub($image->file))
                ->filter()
                ->values()
                ->all()
            : [];
        $publisher = $resource->relationLoaded('user') ? $resource->user : null;
        $publisherAvatar = $publisher?->relationLoaded('avatarFile') && $publisher->avatarFile
            ? self::fileStub($publisher->avatarFile)
            : null;
        $publisherBanner = $publisher?->relationLoaded('profileBannerFile') && $publisher->profileBannerFile
            ? self::fileStub($publisher->profileBannerFile)
            : null;
        $growthLevel = $publisher?->userGrowthAccount?->level;
        $growthLevelIcon = self::fileStub($growthLevel?->iconFile);
        $membership = $publisher?->userMembership;
        $membershipActive = $membership
            && (int)$membership->status === 1
            && ($membership->expires_at === null || (string)$membership->expires_at > date('Y-m-d H:i:s'));
        $membershipLevel = $membershipActive ? $membership?->membershipLevel : null;
        $membershipIcon = self::fileStub($membershipLevel?->iconFile);

        return [
            'id' => (int)$resource->id,
            'resource_no' => (string)$resource->resource_no,
            'title' => (string)$resource->title,
            'subtitle' => (string)($resource->subtitle ?? ''),
            'slug' => (string)$resource->slug,
            'summary' => (string)($resource->summary ?? ''),
            'content_type' => (string)$resource->content_type,
            'detail_template' => $detailTemplate,
            'primary_category_id' => (int)$resource->primary_category_id,
            'category' => $category ? [
                'id' => (int)$category->id,
                'name' => (string)$category->name,
                'slug' => (string)$category->slug,
            ] : null,
            'cover' => $cover,
            'cover_url' => $cover['url'] ?? null,
            'attachments' => $attachments,
            'access_type' => (string)$resource->access_type,
            'price' => (float)$resource->price,
            'points_price' => (int)$resource->points_price,
            'allow_download' => (int)$resource->allow_download,
            'is_featured' => (int)$resource->is_featured,
            'is_top' => (int)$resource->is_top,
            'tags' => $tags->map(static fn ($tag) => [
                'id' => (int)$tag->id,
                'name' => (string)$tag->name,
                'slug' => (string)$tag->slug,
                'color' => (string)($tag->color ?? ''),
            ])->values()->all(),
            'author_name' => (string)($resource->author_name ?? ''),
            'publisher' => $publisher ? [
                'id' => (int)$publisher->id,
                'name' => (string)($publisher->nickname ?: $publisher->username),
                'avatar_url' => (string)($publisherAvatar['url'] ?? ''),
                'profile_banner_url' => (string)($publisherBanner['url'] ?? ''),
                'bio' => (string)($publisher->bio ?? ''),
                'is_platform' => false,
                'is_verified' => self::userVerification($publisher)['verified'],
                'verification_label' => self::userVerification($publisher)['label'],
                'verification_icon_url' => self::userVerification($publisher)['icon_url'],
                'level' => (int)($growthLevel?->level ?? 1),
                'level_name' => (string)($growthLevel?->name ?? '新用户'),
                'level_icon_url' => (string)($growthLevelIcon['url'] ?? ''),
                'level_color' => (string)($growthLevel?->color ?? '#94a3b8'),
                'membership_name' => (string)($membershipLevel?->name ?? ''),
                'membership_icon_url' => (string)($membershipIcon['url'] ?? ''),
                'membership_color' => (string)($membershipLevel?->color ?? ''),
            ] : null,
            'published_at' => self::formatDatetime($resource->published_at),
            'view_count' => (int)($stat?->view_count ?? 0),
            'like_count' => (int)($stat?->like_count ?? 0),
            'favorite_count' => (int)($stat?->favorite_count ?? 0),
            'comment_count' => (int)($stat?->comment_count ?? 0),
            'download_count' => (int)($stat?->download_count ?? 0),
            'purchase_count' => (int)($stat?->purchase_count ?? 0),
            'serial' => $serial ? [
                'id' => (int)$serial->id,
                'serial_type' => (string)$serial->serial_type,
                'serial_status' => (string)$serial->serial_status,
                'author' => (string)($serial->author ?? ''),
                'total_chapters' => (int)$serial->total_chapters,
                'latest_chapter_title' => (string)($serial->latest_chapter_title ?? ''),
                'latest_updated_at' => self::formatDatetime($serial->latest_updated_at),
            ] : null,
        ];
    }

    public static function publishedResourceQuery()
    {
        return Resource::query()->where('status', 2);
    }

    /**
     * 分类页配置：模板 + 详情装修 widgets（供分类页 / 资源详情共用）
     *
     * @return array{
     *   list_template:string,
     *   detail_template:string,
     *   reader_mode:string,
     *   content_mode:string,
     *   page_size:int,
     *   load_mode:string,
     *   main_widgets:list<array<string,mixed>>,
     *   sidebar_widgets:list<array<string,mixed>>
     * }
     */
    public static function resolveCategoryDisplay(?Category $category): array
    {
        $contentType = (string)($category?->content_type ?: 'marketplace');
        /** @var CategoryDisplayConfig|null $config */
        $config = null;
        if ($category) {
            if (!$category->relationLoaded('categoryDisplayConfig')) {
                $category->load('categoryDisplayConfig');
            }
            $config = $category->categoryDisplayConfig;
        }

        $listConfig = is_array($config?->list_config) ? $config->list_config : [];
        $detailConfig = is_array($config?->detail_config) ? $config->detail_config : [];

        $listTemplate = (string)($listConfig['list_template'] ?? '');
        $detailTemplate = (string)($detailConfig['detail_template'] ?? '');
        if ($detailTemplate === '') {
            $detailTemplate = $contentType;
        }
        if ($listTemplate === '') {
            $listTemplate = match ($contentType) {
                'gallery' => 'gallery_grid',
                'serial' => 'serial_list',
                'article' => 'article_list',
                'forum' => 'forum_list',
                default => 'resource_card',
            };
        }

        $readerMode = (string)($detailConfig['reader_mode'] ?? '');
        $contentMode = (string)($detailConfig['content_mode'] ?? '');
        if ($detailTemplate === 'serial') {
            if ($readerMode === '') {
                $readerMode = 'novel';
            }
            if ($contentMode === '') {
                $contentMode = $readerMode === 'video' ? 'episodes' : 'chapters';
            }
        } else {
            $readerMode = '';
            $contentMode = '';
        }

        $mainWidgets = $detailConfig['main_widgets'] ?? $detailConfig['mainWidgets'] ?? [];
        $sidebarWidgets = $detailConfig['sidebar_widgets'] ?? $detailConfig['sidebarWidgets'] ?? [];

        return [
            'list_template' => $listTemplate,
            'detail_template' => $detailTemplate,
            'reader_mode' => $readerMode,
            'content_mode' => $contentMode,
            'page_size' => max(1, (int)($config?->page_size ?: 20)),
            'load_mode' => (string)($config?->load_mode ?: 'pagination'),
            'main_widgets' => is_array($mainWidgets) ? array_values($mainWidgets) : [],
            'sidebar_widgets' => is_array($sidebarWidgets) ? array_values($sidebarWidgets) : [],
            'search_config' => is_array($listConfig['search'] ?? null) ? $listConfig['search'] : [],
        ];
    }

    /**
     * 资源详情里的分类摘要（含装修布局）
     *
     * @return array<string, mixed>|null
     */
    public static function formatResourceCategory(?Category $category): ?array
    {
        if (!$category) {
            return null;
        }

        $display = self::resolveCategoryDisplay($category);

        return [
            'id' => (int)$category->id,
            'name' => (string)$category->name,
            'slug' => (string)$category->slug,
            'content_type' => (string)$category->content_type,
            'list_template' => $display['list_template'],
            'detail_template' => $display['detail_template'],
            'reader_mode' => $display['reader_mode'],
            'content_mode' => $display['content_mode'],
            'page_size' => $display['page_size'],
            'load_mode' => $display['load_mode'],
            'main_widgets' => $display['main_widgets'],
            'sidebar_widgets' => $display['sidebar_widgets'],
            'search_config' => $display['search_config'],
        ];
    }

    /**
     * C 端登录用户摘要（登录 / me / 资料更新共用）
     *
     * @return array<string, mixed>
     */
    public static function formatUser(User $user): array
    {
        if (!$user->relationLoaded('avatarFile')) {
            $user->load('avatarFile:id,url,path,original_name,file_type,extension');
        }
        if (!$user->relationLoaded('profileBannerFile')) {
            $user->load('profileBannerFile:id,url,path,original_name,file_type,extension');
        }
        if (!$user->relationLoaded('userPointAccount')) {
            $user->load('userPointAccount:id,user_id,points');
        }
        if (!$user->relationLoaded('userGrowthAccount')) {
            $user->load([
                'userGrowthAccount.level:id,level,name,icon_file_id,color',
                'userGrowthAccount.level.iconFile:id,url',
            ]);
        }
        if (!$user->relationLoaded('userWallet')) {
            $user->load('userWallet:id,user_id,balance');
        }
        if (!$user->relationLoaded('userMembership')) {
            $user->load([
                'userMembership.membershipLevel:id,name,code,icon_file_id,color',
                'userMembership.membershipLevel.iconFile:id,url',
            ]);
        }

        $growth = $user->userGrowthAccount;
        $level = $growth?->level;
        $membership = $user->userMembership;
        $membershipActive = $membership
            && (int)$membership->status === 1
            && ($membership->expires_at === null || (string)$membership->expires_at > date('Y-m-d H:i:s'));
        $avatar = self::fileStub($user->avatarFile);
        $profileBanner = self::fileStub($user->profileBannerFile);
        $levelIcon = self::fileStub($level?->iconFile);
        $membershipIcon = $membershipActive
            ? self::fileStub($membership?->membershipLevel?->iconFile)
            : null;

        $birthday = $user->birthday;
        if ($birthday instanceof \DateTimeInterface) {
            $birthday = $birthday->format('Y-m-d');
        } elseif ($birthday !== null && $birthday !== '') {
            $birthday = substr((string)$birthday, 0, 10);
        } else {
            $birthday = null;
        }

        return [
            'id' => $user->id,
            'username' => $user->username,
            'nickname' => $user->nickname,
            'email' => $user->email,
            'avatar_file_id' => $user->avatar_file_id ? (int)$user->avatar_file_id : null,
            'avatar_url' => $avatar['url'] ?? '',
            'profile_banner_file_id' => $user->profile_banner_file_id ? (int)$user->profile_banner_file_id : null,
            'profile_banner_url' => $profileBanner['url'] ?? '',
            'bio' => (string)($user->bio ?? ''),
            'gender' => (int)($user->gender ?? 0),
            'birthday' => $birthday,
            'status' => (int)$user->status,
            'email_verified_at' => $user->email_verified_at
                ? (string)$user->email_verified_at
                : null,
            'is_verified' => self::userVerification($user)['verified'],
            'verification_label' => self::userVerification($user)['label'],
            'verification_icon_url' => self::userVerification($user)['icon_url'],
            'points' => (int)($user->userPointAccount?->points ?? 0),
            'balance' => (float)($user->userWallet?->balance ?? 0),
            'level' => (int)($level?->level ?? 1),
            'level_name' => (string)($level?->name ?? '新用户'),
            'level_icon_url' => $levelIcon['url'] ?? '',
            'level_color' => (string)($level?->color ?? '#94a3b8'),
            'membership_name' => $membershipActive
                ? (string)($membership?->membershipLevel?->name ?? '')
                : '',
            'membership_icon_url' => $membershipIcon['url'] ?? '',
            'membership_color' => $membershipActive
                ? (string)($membership?->membershipLevel?->color ?? '#f59e0b')
                : '',
            'membership_expires_at' => $membershipActive
                ? self::formatDatetime($membership?->expires_at)
                : null,
            'created_at' => $user->created_at ? (string)$user->created_at : null,
        ];
    }
}

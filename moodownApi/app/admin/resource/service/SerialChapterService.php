<?php

namespace app\admin\resource\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\model\Resource;
use app\common\model\ResourceFileDirectory;
use app\common\model\ResourceFileRelation;
use app\common\model\Serial;
use app\common\model\SerialChapter;
use app\common\model\SerialChapterContent;
use app\common\service\FileService as CommonFileService;
use app\common\service\NovelTxtChapterSplitter;
use support\Db;
use ZipArchive;

/**
 * 连载章节：按常见分发格式从文件抽取。
 * - 小说：读 .txt，按「第X章」等标题拆整本；多文件则各自先拆，拆不出再整文件一章
 * - 漫画：pdf/cbz/cbr 一话；回退图片文件夹
 * - 动漫：视频文件一集
 * 手动新增仅为补充。
 */
class SerialChapterService extends BasicService
{
    private const NOVEL_EXT = ['txt'];
    private const COMIC_FILE_EXT = ['pdf', 'cbz', 'cbr'];
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'];
    private const VIDEO_EXT = ['mp4', 'mkv', 'webm', 'avi', 'mov', 'm4v', 'flv'];

    public function __construct(
        protected NovelTxtChapterSplitter $novelSplitter = new NovelTxtChapterSplitter(),
        protected CommonFileService $fileService = new CommonFileService(),
    ) {
    }

    /**
     * @return array{resource:array,serial:array,chapters:array,package:array,candidates:array,import_hint:string}
     */
    public function overview(int $resourceId): array
    {
        [$resource, $serial] = $this->requireSerialResource($resourceId);

        $chapters = SerialChapter::query()
            ->where('serial_id', $serial->id)
            ->orderBy('sort')
            ->orderBy('chapter_no')
            ->orderBy('id')
            ->get()
            ->map(fn (SerialChapter $c) => $this->formatChapter($c))
            ->all();

        $dirs = ResourceFileDirectory::query()
            ->where('resource_id', $resourceId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $packageFile = $this->resolvePrimaryPackageFile($resourceId);
        $candidates = $this->buildCandidates($serial, $dirs, $resource, $packageFile, false);

        return [
            'resource' => [
                'id' => (int)$resource->id,
                'title' => $resource->title,
                'resource_no' => $resource->resource_no,
                'status' => (int)$resource->status,
                'content_type' => $resource->content_type,
            ],
            'serial' => [
                'id' => (int)$serial->id,
                'serial_type' => $serial->serial_type,
                'serial_status' => $serial->serial_status,
                'total_chapters' => (int)$serial->total_chapters,
                'latest_chapter_title' => $serial->latest_chapter_title,
            ],
            'chapters' => $chapters,
            'package' => [
                'directory_count' => $dirs->where('node_type', 'directory')->count(),
                'file_count' => $dirs->where('node_type', 'file')->count(),
                'has_directories' => $dirs->isNotEmpty(),
                'has_source' => $dirs->isNotEmpty() || $this->isPlainTxtPackage($packageFile),
                'package_name' => $packageFile?->original_name,
            ],
            'candidates' => array_map(function (array $item) {
                unset($item['content']);
                return $item;
            }, $candidates),
            'import_hint' => $this->importHint((string)$serial->serial_type),
        ];
    }

    /**
     * @return array{imported:int,skipped:int,chapters:array,serial:array}
     */
    public function importFromPackage(int $resourceId): array
    {
        [$resource, $serial] = $this->requireSerialResource($resourceId);

        $dirs = ResourceFileDirectory::query()
            ->where('resource_id', $resourceId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $packageFile = $this->resolvePrimaryPackageFile($resourceId);
        if ($dirs->isEmpty() && !$this->isPlainTxtPackage($packageFile)) {
            throw new BusinessException('请先上传小说/漫画文件（txt 或含章节的 zip）', 42201);
        }

        $candidates = $this->buildCandidates($serial, $dirs, $resource, $packageFile, true);
        if ($candidates === []) {
            throw new BusinessException('未识别到可导入的章节，请检查文件格式与章标题', 42201);
        }

        $existingPaths = [];
        $existing = SerialChapter::query()->where('serial_id', $serial->id)->get();
        foreach ($existing as $ch) {
            $content = SerialChapterContent::query()->where('chapter_id', $ch->id)->first();
            $blocks = is_array($content?->content_blocks) ? $content->content_blocks : [];
            $path = (string)($blocks['source']['relative_path'] ?? '');
            if ($path !== '') {
                $existingPaths[$path] = true;
            }
        }

        $imported = 0;
        $skipped = 0;
        $startNo = (float)(SerialChapter::query()->where('serial_id', $serial->id)->max('chapter_no') ?: 0);

        Db::transaction(function () use ($serial, $candidates, &$existingPaths, &$imported, &$skipped, &$startNo) {
            $sortBase = (int)(SerialChapter::query()->where('serial_id', $serial->id)->max('sort') ?: 0);

            foreach ($candidates as $item) {
                $path = (string)$item['relative_path'];
                if (isset($existingPaths[$path])) {
                    $skipped++;
                    continue;
                }

                $body = (string)($item['content'] ?? '');
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
                $startNo += 1;
                $sortBase += 1;

                $chapter = SerialChapter::query()->create([
                    'serial_id' => $serial->id,
                    'volume_id' => null,
                    'chapter_no' => $startNo,
                    'title' => $item['title'],
                    'subtitle' => '',
                    'summary' => '',
                    'cover_file_id' => null,
                    'access_type' => 'free',
                    'price' => 0,
                    'points_price' => 0,
                    'preview_percentage' => 0,
                    'word_count' => $plain !== '' ? mb_strlen($plain) : 0,
                    'image_count' => (int)($item['image_count'] ?? 0),
                    'duration' => 0,
                    'view_count' => 0,
                    'purchase_count' => 0,
                    'status' => 2,
                    'is_preview' => 0,
                    'sort' => $sortBase,
                    'published_at' => date('Y-m-d H:i:s'),
                ]);

                SerialChapterContent::query()->create([
                    'chapter_id' => $chapter->id,
                    'content' => $body,
                    'editor_type' => 'text',
                    'content_blocks' => [
                        'source' => [
                            'relative_path' => $path,
                            'file_path' => (string)($item['file_path'] ?? ''),
                            'directory_id' => $item['directory_id'] ?? null,
                            'node_type' => $item['node_type'] ?? 'file',
                            'extension' => $item['extension'] ?? '',
                            'source_kind' => $item['source_kind'] ?? '',
                            'split_index' => $item['split_index'] ?? null,
                        ],
                    ],
                ]);

                $existingPaths[$path] = true;
                $imported++;
            }

            $this->refreshSerialCache($serial);
        });

        $overview = $this->overview($resourceId);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'chapters' => $overview['chapters'],
            'serial' => $overview['serial'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createManual(int $resourceId, array $data): array
    {
        [, $serial] = $this->requireSerialResource($resourceId);

        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new BusinessException('请填写章节标题', 42201);
        }

        $chapterNo = $data['chapter_no'] ?? null;
        $chapterNo = ($chapterNo === null || $chapterNo === '')
            ? ((float)(SerialChapter::query()->where('serial_id', $serial->id)->max('chapter_no') ?: 0) + 1)
            : (float)$chapterNo;

        $status = (int)($data['status'] ?? 2);
        if (!in_array($status, [0, 2], true)) {
            $status = 2;
        }

        $chapter = Db::transaction(function () use ($serial, $title, $chapterNo, $status, $data) {
            $sort = (int)(SerialChapter::query()->where('serial_id', $serial->id)->max('sort') ?: 0) + 1;
            $body = (string)($data['content'] ?? '');
            $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
            $chapter = SerialChapter::query()->create([
                'serial_id' => $serial->id,
                'volume_id' => null,
                'chapter_no' => $chapterNo,
                'title' => $title,
                'subtitle' => trim((string)($data['subtitle'] ?? '')),
                'summary' => trim((string)($data['summary'] ?? '')),
                'cover_file_id' => null,
                'access_type' => in_array(($data['access_type'] ?? 'free'), ['free', 'paid', 'member'], true)
                    ? $data['access_type']
                    : 'free',
                'price' => round((float)($data['price'] ?? 0), 2),
                'points_price' => max(0, (int)($data['points_price'] ?? 0)),
                'preview_percentage' => 0,
                'word_count' => $plain !== '' ? mb_strlen($plain) : 0,
                'image_count' => 0,
                'duration' => 0,
                'view_count' => 0,
                'purchase_count' => 0,
                'status' => $status,
                'is_preview' => !empty($data['is_preview']) ? 1 : 0,
                'sort' => $sort,
                'published_at' => $status === 2 ? date('Y-m-d H:i:s') : null,
            ]);

            SerialChapterContent::query()->create([
                'chapter_id' => $chapter->id,
                'content' => $body,
                'editor_type' => (string)($data['editor_type'] ?? 'html') ?: 'html',
                'content_blocks' => [
                    'source' => ['manual' => true],
                ],
            ]);

            $this->refreshSerialCache($serial);

            return $chapter;
        });

        return $this->formatChapter($chapter);
    }

    public function batchAccess(int $resourceId, array $data): array
    {
        [, $serial] = $this->requireSerialResource($resourceId);
        $freeCount = max(0, (int)($data['free_count'] ?? 0));
        $accessType = in_array(($data['access_type'] ?? ''), ['paid', 'member'], true) ? (string)$data['access_type'] : 'paid';
        $price = round(max(0, (float)($data['price'] ?? 0)), 2);
        $pointsPrice = max(0, (int)($data['points_price'] ?? 0));
        $chapters = SerialChapter::query()->where('serial_id', $serial->id)->orderBy('chapter_no')->orderBy('id')->get();

        Db::transaction(function () use ($chapters, $freeCount, $accessType, $price, $pointsPrice) {
            foreach ($chapters as $index => $chapter) {
                $isFree = $index < $freeCount;
                $chapter->access_type = $isFree ? 'free' : $accessType;
                $chapter->price = $isFree ? 0 : $price;
                $chapter->points_price = $isFree ? 0 : $pointsPrice;
                $chapter->is_preview = 0;
                $chapter->save();
            }
        });

        return [
            'updated' => $chapters->count(),
            'free_count' => min($freeCount, $chapters->count()),
            'chapters' => $chapters->map(fn (SerialChapter $chapter) => $this->formatChapter($chapter->refresh()))->values()->all(),
        ];
    }

    public function destroy(int $resourceId, int $chapterId): void
    {
        [, $serial] = $this->requireSerialResource($resourceId);

        /** @var SerialChapter|null $chapter */
        $chapter = SerialChapter::query()
            ->where('serial_id', $serial->id)
            ->where('id', $chapterId)
            ->first();

        if (!$chapter) {
            throw new BusinessException('章节不存在', 40444);
        }

        Db::transaction(function () use ($chapter, $serial) {
            SerialChapterContent::query()->where('chapter_id', $chapter->id)->delete();
            $chapter->delete();
            $this->refreshSerialCache($serial);
        });
    }

    /**
     * @return array{0:Resource,1:Serial}
     */
    protected function requireSerialResource(int $resourceId): array
    {
        /** @var Resource|null $resource */
        $resource = Resource::query()->find($resourceId);
        if (!$resource) {
            throw new BusinessException('资源不存在', 40443);
        }

        /** @var Serial|null $serial */
        $serial = Serial::query()->where('resource_id', $resourceId)->first();
        if (!$serial) {
            throw new BusinessException('该资源不是连载作品', 42201);
        }

        return [$resource, $serial];
    }

    /**
     * @param \Illuminate\Support\Collection<int, ResourceFileDirectory> $dirs
     * @return list<array<string,mixed>>
     */
    protected function buildCandidates(
        Serial $serial,
        $dirs,
        Resource $resource,
        ?File $packageFile,
        bool $withContent
    ): array {
        $type = (string)$serial->serial_type;
        $candidates = match ($type) {
            'comic' => $this->buildComicCandidates($dirs),
            'anime' => $this->buildFileCandidates($dirs, self::VIDEO_EXT),
            default => $this->buildNovelCandidates($dirs, $packageFile, $withContent),
        };

        usort($candidates, function ($a, $b) {
            return strnatcasecmp((string)$a['relative_path'], (string)$b['relative_path']);
        });

        return array_values($candidates);
    }

    /**
     * 小说：读取 txt，优先按正文「第X章」拆整本。
     *
     * @param \Illuminate\Support\Collection<int, ResourceFileDirectory> $dirs
     * @return list<array<string,mixed>>
     */
    protected function buildNovelCandidates($dirs, ?File $packageFile, bool $withContent): array
    {
        $txtNodes = [];
        foreach ($dirs as $node) {
            if ($node->node_type !== 'file') {
                continue;
            }
            if (!in_array(strtolower((string)$node->extension), self::NOVEL_EXT, true)) {
                continue;
            }
            $txtNodes[] = $node;
        }

        // 直接上传整本 txt（无 zip 目录）
        if ($txtNodes === [] && $this->isPlainTxtPackage($packageFile)) {
            try {
                return $this->expandNovelTxt(
                    filePath: (string)$packageFile->original_name,
                    directoryId: null,
                    raw: $this->readPackageFileBytes($packageFile),
                    withContent: $withContent,
                );
            } catch (BusinessException $e) {
                if (!$withContent) {
                    return [[
                        'directory_id' => null,
                        'relative_path' => (string)$packageFile->original_name,
                        'file_path' => (string)$packageFile->original_name,
                        'title' => $this->titleFromName((string)$packageFile->original_name) . '（导入时按正文拆章）',
                        'node_type' => 'file',
                        'extension' => 'txt',
                        'image_count' => 0,
                        'source_kind' => 'txt_pending_split',
                    ]];
                }
                throw $e;
            }
        }

        if ($txtNodes === []) {
            return [];
        }

        if (!$packageFile) {
            // 无法读内容时，先按文件名占位（导入时仍会再读）
            return $this->buildFileCandidates($dirs, self::NOVEL_EXT);
        }

        $candidates = [];
        try {
            $this->withLocalPackage($packageFile, function (string $localPath) use ($packageFile, $txtNodes, $withContent, &$candidates) {
                $ext = strtolower((string)$packageFile->extension);
                foreach ($txtNodes as $node) {
                    $relative = (string)$node->relative_path;
                    $raw = in_array($ext, ['zip'], true)
                        ? $this->readZipEntry($localPath, $relative)
                        : ($relative === (string)$packageFile->original_name || $relative === basename((string)$packageFile->path)
                            ? (string)file_get_contents($localPath)
                            : '');
                    if ($raw === '') {
                        continue;
                    }
                    foreach ($this->expandNovelTxt($relative, (int)$node->id, $raw, $withContent) as $item) {
                        $candidates[] = $item;
                    }
                }
            });
        } catch (BusinessException $e) {
            // 预览失败时退回「按 txt 文件」占位，导入时再报错
            if (!$withContent) {
                $fallback = $this->buildFileCandidates($dirs, self::NOVEL_EXT);
                foreach ($fallback as &$item) {
                    $item['source_kind'] = 'txt_pending_split';
                    $item['title'] = $item['title'] . '（导入时按正文拆章）';
                }
                unset($item);
                return $fallback;
            }
            throw $e;
        }

        return $candidates;
    }

    /**
     * @return list<array<string,mixed>>
     */
    protected function expandNovelTxt(string $filePath, ?int $directoryId, string $raw, bool $withContent): array
    {
        if (strlen($raw) > $this->novelSplitter->maxBytes()) {
            throw new BusinessException('小说文件过大，暂不支持超过 40MB 的 TXT 拆章', 42201);
        }

        $parts = $this->novelSplitter->split($raw);
        $isBookSplit = count($parts) >= 2 && !($parts[0]['title'] === '正文' && count($parts) === 1);
        // split() 在无法识别标题时返回单章「正文」
        if (count($parts) === 1 && ($parts[0]['title'] ?? '') === '正文') {
            $isBookSplit = false;
            $parts[0]['title'] = $this->titleFromName(basename($filePath));
        }

        $out = [];
        foreach ($parts as $index => $part) {
            $key = $isBookSplit ? ($filePath . '#' . ($index + 1)) : $filePath;
            $item = [
                'directory_id' => $directoryId,
                'relative_path' => $key,
                'file_path' => $filePath,
                'title' => (string)$part['title'],
                'node_type' => 'file',
                'extension' => 'txt',
                'image_count' => 0,
                'source_kind' => $isBookSplit ? 'novel_txt_split' : 'novel_txt_file',
                'split_index' => $isBookSplit ? ($index + 1) : null,
            ];
            if ($withContent) {
                $item['content'] = (string)$part['content'];
            }
            $out[] = $item;
        }

        return $out;
    }

    /**
     * @param \Illuminate\Support\Collection<int, ResourceFileDirectory> $dirs
     * @return list<array<string,mixed>>
     */
    protected function buildComicCandidates($dirs): array
    {
        $fileCandidates = $this->buildFileCandidates($dirs, self::COMIC_FILE_EXT);
        if ($fileCandidates !== []) {
            return $fileCandidates;
        }

        $byParent = [];
        foreach ($dirs as $node) {
            $pid = $node->parent_id === null ? 0 : (int)$node->parent_id;
            $byParent[$pid][] = $node;
        }

        $candidates = [];
        foreach ($dirs as $node) {
            if ($node->node_type !== 'directory') {
                continue;
            }
            $children = $byParent[(int)$node->id] ?? [];
            $images = array_values(array_filter($children, function ($c) {
                return $c->node_type === 'file'
                    && in_array(strtolower((string)$c->extension), self::IMAGE_EXT, true);
            }));
            if ($images === []) {
                continue;
            }
            $candidates[] = [
                'directory_id' => (int)$node->id,
                'relative_path' => (string)$node->relative_path,
                'title' => $this->titleFromName((string)$node->name),
                'node_type' => 'directory',
                'extension' => '',
                'image_count' => count($images),
                'source_kind' => 'image_folder',
            ];
        }

        return $candidates;
    }

    /**
     * @param \Illuminate\Support\Collection<int, ResourceFileDirectory> $dirs
     * @param list<string> $extensions
     * @return list<array<string,mixed>>
     */
    protected function buildFileCandidates($dirs, array $extensions): array
    {
        $candidates = [];
        foreach ($dirs as $node) {
            if ($node->node_type !== 'file') {
                continue;
            }
            $ext = strtolower((string)$node->extension);
            if (!in_array($ext, $extensions, true)) {
                continue;
            }
            $candidates[] = [
                'directory_id' => (int)$node->id,
                'relative_path' => (string)$node->relative_path,
                'file_path' => (string)$node->relative_path,
                'title' => $this->titleFromName((string)$node->name),
                'node_type' => 'file',
                'extension' => $ext,
                'image_count' => 0,
                'source_kind' => $ext,
            ];
        }

        return $candidates;
    }

    protected function importHint(string $serialType): string
    {
        return match ($serialType) {
            'comic' => '漫画按包内每个 .pdf / .cbz / .cbr 识别为一话；若无此类文件，再按「图片文件夹」识别。',
            'anime' => '动漫按包内每个视频文件（mp4/mkv 等）识别为一集。',
            default => '小说读取 .txt：整本会按「第X章 / 楔子 / 番外」等标题自动拆章；若是多文件且拆不出标题，则每个 txt 算一章。',
        };
    }

    protected function isPlainTxtPackage(?File $file): bool
    {
        return $file && strtolower((string)$file->extension) === 'txt';
    }

    protected function resolvePrimaryPackageFile(int $resourceId): ?File
    {
        /** @var ResourceFileRelation|null $relation */
        $relation = ResourceFileRelation::query()
            ->with('file')
            ->where('resource_id', $resourceId)
            ->where('status', 1)
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->first();

        return $relation?->file;
    }

    /**
     * @template T
     * @param callable(string):T $callback
     * @return T
     */
    protected function withLocalPackage(File $file, callable $callback): mixed
    {
        $tmp = tempnam(sys_get_temp_dir(), 'mo_pkg_');
        if ($tmp === false) {
            throw new BusinessException('无法创建临时文件', 50070);
        }
        $local = $tmp . '.' . strtolower((string)($file->extension ?: 'bin'));
        @unlink($tmp);

        try {
            $bytes = $this->readPackageFileBytes($file);
            if (file_put_contents($local, $bytes) === false) {
                throw new BusinessException('章节包落地失败', 50071);
            }
            return $callback($local);
        } finally {
            if (is_file($local)) {
                @unlink($local);
            }
        }
    }

    protected function readPackageFileBytes(File $file): string
    {
        $metadata = is_array($file->metadata) ? $file->metadata : [];
        $stagedPath = (string)($metadata['staging']['local_path'] ?? '');
        if ($stagedPath !== '' && is_file($stagedPath)) {
            $bytes = file_get_contents($stagedPath);
            if ($bytes !== false && $bytes !== '') {
                return $bytes;
            }
        }

        $url = '';
        if ((string)$file->disk === CommonFileService::DISK_BAIDU_PAN) {
            $url = $this->fileService->getBaiduDownloadUrl($file);
        } elseif ((string)$file->url !== '') {
            $url = (string)$file->url;
        }

        if ($url === '') {
            throw new BusinessException('章节包没有可用下载地址，无法拆章', 40421);
        }

        $ctx = stream_context_create([
            'http' => ['timeout' => 120, 'follow_location' => 1],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $bytes = @file_get_contents($url, false, $ctx);
        if ($bytes === false || $bytes === '') {
            throw new BusinessException('下载章节包失败，请稍后重试', 50072);
        }

        return $bytes;
    }

    protected function readZipEntry(string $zipPath, string $relativePath): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new BusinessException('服务器未启用 PHP zip 扩展', 50060);
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new BusinessException('无法打开章节压缩包', 40061);
        }
        try {
            $content = $zip->getFromName($relativePath);
            if ($content === false) {
                // 兼容反斜杠路径
                $alt = str_replace('/', '\\', $relativePath);
                $content = $zip->getFromName($alt);
            }
            if ($content === false) {
                throw new BusinessException('压缩包内找不到文件：' . $relativePath, 40445);
            }
            return (string)$content;
        } finally {
            $zip->close();
        }
    }

    protected function titleFromName(string $name): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = $base !== '' ? $base : $name;
        return mb_substr(trim($base), 0, 200) ?: '未命名章节';
    }

    protected function refreshSerialCache(Serial $serial): void
    {
        $latest = SerialChapter::query()
            ->where('serial_id', $serial->id)
            ->orderByDesc('chapter_no')
            ->orderByDesc('id')
            ->first();

        $total = SerialChapter::query()->where('serial_id', $serial->id)->count();

        $serial->total_chapters = $total;
        $serial->latest_chapter_id = $latest?->id;
        $serial->latest_chapter_title = $latest?->title ?? '';
        $serial->latest_updated_at = $latest ? date('Y-m-d H:i:s') : null;
        $serial->save();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatChapter(SerialChapter $chapter): array
    {
        $content = SerialChapterContent::query()->where('chapter_id', $chapter->id)->first();
        $blocks = is_array($content?->content_blocks) ? $content->content_blocks : [];
        $source = is_array($blocks['source'] ?? null) ? $blocks['source'] : [];

        return [
            'id' => (int)$chapter->id,
            'serial_id' => (int)$chapter->serial_id,
            'chapter_no' => (float)$chapter->chapter_no,
            'title' => $chapter->title,
            'subtitle' => $chapter->subtitle,
            'access_type' => $chapter->access_type,
            'price' => (float)$chapter->price,
            'points_price' => (int)$chapter->points_price,
            'status' => (int)$chapter->status,
            'is_preview' => (int)$chapter->is_preview,
            'sort' => (int)$chapter->sort,
            'image_count' => (int)$chapter->image_count,
            'word_count' => (int)$chapter->word_count,
            'source_path' => (string)($source['relative_path'] ?? ''),
            'source_kind' => (string)($source['source_kind'] ?? ''),
            'is_manual' => !empty($source['manual']),
            'published_at' => $chapter->published_at
                ? (is_string($chapter->published_at) ? $chapter->published_at : $chapter->published_at->format('Y-m-d H:i:s'))
                : null,
            'created_at' => (string)$chapter->created_at,
        ];
    }
}

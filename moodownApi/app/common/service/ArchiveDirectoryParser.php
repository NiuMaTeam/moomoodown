<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use ZipArchive;

/**
 * 本地读取压缩包目录结构（不落地解压内容，仅枚举条目）
 */
class ArchiveDirectoryParser
{
    public function __construct(
        protected int $maxEntries = 20000,
        protected int $maxDepth = 32,
        protected int $maxTotalSize = 0, // 0 = 不限制条目累计大小
    ) {
    }

    /**
     * @return array{
     *   parse_status: string,
     *   parse_error: ?string,
     *   file_count: int,
     *   dir_count: int,
     *   total_size: int,
     *   max_depth: int,
     *   entries: list<array<string,mixed>>,
     *   tree: list<array<string,mixed>>
     * }
     */
    public function parse(string $localPath, string $extension = ''): array
    {
        $ext = strtolower(ltrim($extension !== '' ? $extension : pathinfo($localPath, PATHINFO_EXTENSION), '.'));

        if ($ext === 'zip') {
            return $this->parseZip($localPath);
        }

        return [
            'parse_status' => 'unsupported',
            'parse_error' => '暂仅支持 zip 目录解析（.' . $ext . ' 可上传，目录树需后续支持）',
            'file_count' => 0,
            'dir_count' => 0,
            'total_size' => 0,
            'max_depth' => 0,
            'entries' => [],
            'tree' => [],
        ];
    }

    /**
     * @return array{
     *   parse_status: string,
     *   parse_error: ?string,
     *   file_count: int,
     *   dir_count: int,
     *   total_size: int,
     *   max_depth: int,
     *   entries: list<array<string,mixed>>,
     *   tree: list<array<string,mixed>>
     * }
     */
    protected function parseZip(string $localPath): array
    {
        if (!is_readable($localPath)) {
            throw new BusinessException('压缩包不可读，无法解析目录', 40060);
        }
        if (!class_exists(ZipArchive::class)) {
            throw new BusinessException('服务器未启用 PHP zip 扩展', 50060);
        }

        $zip = new ZipArchive();
        $opened = $zip->open($localPath, ZipArchive::RDONLY);
        if ($opened !== true) {
            throw new BusinessException('无法打开 zip 文件（code=' . $opened . '）', 40061);
        }

        try {
            $count = $zip->numFiles;
            if ($count > $this->maxEntries) {
                throw new BusinessException('压缩包内条目过多（>' . $this->maxEntries . '），已拒绝解析', 40062);
            }

            /** @var array<string, array<string,mixed>> $byPath */
            $byPath = [];
            $totalSize = 0;
            $maxDepth = 0;

            for ($i = 0; $i < $count; $i++) {
                $stat = $zip->statIndex($i);
                if (!is_array($stat)) {
                    continue;
                }
                $rawName = (string)($stat['name'] ?? '');
                $path = $this->normalizeEntryPath($rawName);
                if ($path === null) {
                    continue;
                }

                $isDir = str_ends_with($rawName, '/') || (((int)($stat['external_attr'] ?? 0) >> 16) & 0x4000) === 0x4000;
                // 确保父目录节点存在
                $parts = explode('/', $path);
                $accum = '';
                foreach ($parts as $idx => $part) {
                    if ($part === '') {
                        continue;
                    }
                    $accum = $accum === '' ? $part : ($accum . '/' . $part);
                    $depth = $idx + 1;
                    if ($depth > $this->maxDepth) {
                        throw new BusinessException('压缩包目录嵌套过深（>' . $this->maxDepth . '）', 40063);
                    }
                    $isLast = $idx === count($parts) - 1;
                    $nodeIsDir = !$isLast || $isDir;
                    if (!isset($byPath[$accum])) {
                        $size = ($isLast && !$nodeIsDir) ? (int)($stat['size'] ?? 0) : 0;
                        $byPath[$accum] = [
                            'node_type' => $nodeIsDir ? 'directory' : 'file',
                            'name' => $part,
                            'relative_path' => $accum,
                            'extension' => $nodeIsDir ? '' : strtolower((string)pathinfo($part, PATHINFO_EXTENSION)),
                            'file_size' => $size,
                            'depth' => $depth,
                            'sort' => 0,
                            'is_hidden' => str_starts_with($part, '.') ? 1 : 0,
                        ];
                        if (!$nodeIsDir) {
                            $totalSize += $size;
                        }
                    } elseif ($isLast && !$nodeIsDir) {
                        $byPath[$accum]['file_size'] = (int)($stat['size'] ?? 0);
                        $totalSize += (int)($stat['size'] ?? 0);
                    }
                    $maxDepth = max($maxDepth, $depth);
                }

                if ($this->maxTotalSize > 0 && $totalSize > $this->maxTotalSize) {
                    throw new BusinessException('压缩包内文件总大小超限', 40064);
                }
            }
        } finally {
            $zip->close();
        }

        $entries = array_values($byPath);
        usort($entries, static function (array $a, array $b): int {
            return [$a['depth'], $a['relative_path']] <=> [$b['depth'], $b['relative_path']];
        });
        foreach ($entries as $i => &$entry) {
            $entry['sort'] = $i;
        }
        unset($entry);

        $fileCount = 0;
        $dirCount = 0;
        foreach ($entries as $entry) {
            if ($entry['node_type'] === 'directory') {
                $dirCount++;
            } else {
                $fileCount++;
            }
        }

        return [
            'parse_status' => 'done',
            'parse_error' => null,
            'file_count' => $fileCount,
            'dir_count' => $dirCount,
            'total_size' => $totalSize,
            'max_depth' => $maxDepth,
            'entries' => $entries,
            'tree' => $this->buildTree($entries),
        ];
    }

    /**
     * @param list<array<string,mixed>> $entries
     * @return list<array<string,mixed>>
     */
    public function buildTree(array $entries): array
    {
        /** @var array<string, array<string,mixed>> $map */
        $map = [];
        foreach ($entries as $entry) {
            $path = (string)$entry['relative_path'];
            $map[$path] = [
                'name' => (string)$entry['name'],
                'node_type' => (string)$entry['node_type'],
                'relative_path' => $path,
                'extension' => (string)($entry['extension'] ?? ''),
                'file_size' => (int)($entry['file_size'] ?? 0),
                'depth' => (int)($entry['depth'] ?? 0),
                'children' => [],
            ];
        }

        $roots = [];
        foreach ($map as $path => &$node) {
            $parentPath = str_contains($path, '/') ? substr($path, 0, (int)strrpos($path, '/')) : '';
            if ($parentPath !== '' && isset($map[$parentPath])) {
                $map[$parentPath]['children'][] = &$node;
            } else {
                $roots[] = &$node;
            }
        }
        unset($node);

        $sortRecursive = function (array &$nodes) use (&$sortRecursive): void {
            usort($nodes, static fn($a, $b) => [
                ($a['node_type'] === 'directory' ? 0 : 1),
                $a['name'],
            ] <=> [
                ($b['node_type'] === 'directory' ? 0 : 1),
                $b['name'],
            ]);
            foreach ($nodes as &$child) {
                if (!empty($child['children'])) {
                    $sortRecursive($child['children']);
                }
            }
        };
        $sortRecursive($roots);

        return $roots;
    }

    protected function normalizeEntryPath(string $rawName): ?string
    {
        $path = str_replace('\\', '/', $rawName);
        $path = trim($path, '/');
        if ($path === '') {
            return null;
        }
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new BusinessException('压缩包内存在非法路径（路径穿越）', 40065);
            }
            $parts[] = $part;
        }
        if ($parts === []) {
            return null;
        }

        return implode('/', $parts);
    }
}

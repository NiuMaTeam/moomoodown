<?php

namespace app\queue\redis;

use app\admin\resource\service\SerialChapterService;
use app\common\model\File;
use Webman\RedisQueue\Consumer;

final class NovelSplitConsumer implements Consumer
{
    public string $queue = 'novel-split';
    public string $connection = 'default';

    public function consume($data): void
    {
        $resourceId = (int)($data['resource_id'] ?? 0);
        $fileId = (int)($data['file_id'] ?? 0);
        /** @var File|null $file */
        $file = File::query()->find($fileId);
        if (!$file || $resourceId < 1) {
            return;
        }

        $metadata = is_array($file->metadata) ? $file->metadata : [];
        $staging = is_array($metadata['staging'] ?? null) ? $metadata['staging'] : [];
        $localPath = (string)($staging['local_path'] ?? '');
        $staging['split_status'] = 'processing';
        $staging['started_at'] = date('Y-m-d H:i:s');
        unset($staging['error']);
        $metadata['staging'] = $staging;
        $file->metadata = $metadata;
        $file->save();

        try {
            $result = (new SerialChapterService())->importFromPackage($resourceId);
            if ($localPath !== '' && is_file($localPath)) {
                @unlink($localPath);
            }
            $staging['split_status'] = 'completed';
            $staging['completed_at'] = date('Y-m-d H:i:s');
            $staging['imported'] = (int)($result['imported'] ?? 0);
            $staging['skipped'] = (int)($result['skipped'] ?? 0);
            $staging['local_path'] = null;
            $metadata['staging'] = $staging;
            $file->metadata = $metadata;
            $file->save();
        } catch (\Throwable $e) {
            $staging['split_status'] = 'failed';
            $staging['failed_at'] = date('Y-m-d H:i:s');
            $staging['error'] = $e->getMessage();
            $metadata['staging'] = $staging;
            $file->metadata = $metadata;
            $file->save();
            throw $e; // Redis queue retries; local staging is intentionally retained.
        }
    }
}

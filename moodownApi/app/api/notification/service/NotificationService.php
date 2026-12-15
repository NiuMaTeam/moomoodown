<?php

namespace app\api\notification\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\Notification;
use support\Db;

class NotificationService extends BasicService
{
    protected ?string $modelClass = Notification::class;

    /**
     * @return array{items:list<array>,pagination:array,unread_count:int}
     */
    public function list(int $userId, array $filters, int $page, int $pageSize): array
    {
        $page = max(1, $page);
        $pageSize = min(50, max(1, $pageSize));

        $query = Notification::query()
            ->where('user_id', $userId)
            ->orderByDesc('id');

        $unreadOnly = (int)($filters['unread'] ?? 0) === 1;
        if ($unreadOnly) {
            $query->where('is_read', 0);
        }

        $type = trim((string)($filters['type'] ?? ''));
        if ($type !== '') {
            $query->where('type', $type);
        }

        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        $items = [];
        foreach ($result->items() as $row) {
            /** @var Notification $row */
            $items[] = $this->formatItem($row);
        }

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int)$result->currentPage(),
                'page_size' => (int)$result->perPage(),
                'total' => (int)$result->total(),
                'total_pages' => (int)$result->lastPage(),
            ],
            'unread_count' => $this->unreadCount($userId),
            'type_counts' => Notification::query()
                ->where('user_id', $userId)
                ->select('type', Db::raw('COUNT(*) as total'))
                ->groupBy('type')
                ->pluck('total', 'type')
                ->map(fn ($count) => (int)$count)
                ->all(),
        ];
    }

    public function unreadCount(int $userId): int
    {
        return (int)Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->count();
    }

    /**
     * @param list<int>|null $ids null 表示全部未读
     * @return array{affected:int,unread_count:int}
     */
    public function markRead(int $userId, ?array $ids = null): array
    {
        $query = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', 0);

        if ($ids !== null) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (!$ids) {
                throw new BusinessException('请选择要标记的消息', 42201);
            }
            $query->whereIn('id', $ids);
        }

        $now = date('Y-m-d H:i:s');
        $affected = $query->update([
            'is_read' => 1,
            'read_at' => $now,
        ]);

        return [
            'affected' => (int)$affected,
            'unread_count' => $this->unreadCount($userId),
        ];
    }

    /**
     * @return array{unread_count:int}
     */
    public function destroy(int $userId, int $id): array
    {
        $row = Notification::query()
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if (!$row) {
            throw new BusinessException('消息不存在', 40401);
        }

        $row->delete();

        return [
            'unread_count' => $this->unreadCount($userId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatItem(Notification $row): array
    {
        return [
            'id' => (int)$row->id,
            'type' => (string)($row->type ?? 'system'),
            'title' => (string)($row->title ?? ''),
            'content' => (string)($row->content ?? ''),
            'link' => (string)($row->link ?? ''),
            'sender_type' => (string)($row->sender_type ?? 'system'),
            'is_read' => (int)$row->is_read === 1,
            'read_at' => ApiPresenter::formatDatetime($row->read_at),
            'data' => is_array($row->data) ? $row->data : null,
            'created_at' => ApiPresenter::formatDatetime($row->created_at),
        ];
    }
}

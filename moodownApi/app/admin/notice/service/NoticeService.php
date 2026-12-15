<?php

namespace app\admin\notice\service;

use app\admin\auth\support\AdminAuth;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\model\Notice;

class NoticeService extends BasicService
{
    public function items(array $filters, int $page, int $pageSize): array
    {
        $query = Notice::query()->with('imageFile:id,url,path')->orderBy('sort')->orderByDesc('id');
        if (isset($filters['status'])) $query->where('status', (int)$filters['status']);
        if (!empty($filters['keyword'])) { $like = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%'; $query->where(fn($q) => $q->where('title', 'like', $like)->orWhere('content', 'like', $like)); }
        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        return ['items' => array_map(fn($row) => $this->format($row), $result->items()), 'pagination' => ['page'=>(int)$result->currentPage(),'page_size'=>(int)$result->perPage(),'total'=>(int)$result->total()]];
    }
    public function create(array $data): array { $data = $this->normalize($data); $data['created_by'] = AdminAuth::id(); return $this->format(Notice::query()->create($data)->load('imageFile:id,url,path')); }
    public function update(int $id, array $data): array { $row = $this->find($id); $row->fill($this->normalize($data, $row))->save(); return $this->format($row->fresh()->load('imageFile:id,url,path')); }
    public function updateStatus(int $id, int $status): array { $row = $this->find($id); $row->status = $status; $row->save(); return $this->format($row->load('imageFile:id,url,path')); }
    public function destroy(int $id): void { $this->find($id)->delete(); }
    protected function find(int $id): Notice { $row = Notice::query()->find($id); if (!$row) throw new BusinessException('公告不存在', 40490); return $row; }
    protected function normalize(array $data, ?Notice $old = null): array
    {
        $imageId = array_key_exists('image_file_id', $data) ? ($data['image_file_id'] ? (int)$data['image_file_id'] : null) : $old?->image_file_id;
        if ($imageId && !File::query()->whereKey($imageId)->exists()) throw new BusinessException('公告图片不存在', 40491);
        $start = $data['started_at'] ?? $old?->started_at; $end = $data['ended_at'] ?? $old?->ended_at;
        if ($start && $end && strtotime((string)$end) <= strtotime((string)$start)) throw new BusinessException('结束时间必须晚于开始时间', 42201);
        $isForced = (int)($data['is_forced'] ?? $old?->is_forced ?? 0);
        return ['title'=>trim((string)($data['title'] ?? $old?->title ?? '')),'content'=>trim((string)($data['content'] ?? $old?->content ?? '')),'image_file_id'=>$imageId,'button_text'=>trim((string)($data['button_text'] ?? $old?->button_text ?? '')),'button_url'=>trim((string)($data['button_url'] ?? $old?->button_url ?? '')),'status'=>(int)($data['status'] ?? $old?->status ?? 1),'sort'=>(int)($data['sort'] ?? $old?->sort ?? 0),'started_at'=>$start ?: null,'ended_at'=>$end ?: null,'is_forced'=>$isForced,'allow_snooze'=>$isForced ? 0 : (int)($data['allow_snooze'] ?? $old?->allow_snooze ?? 1),'snooze_days'=>max(1,(int)($data['snooze_days'] ?? $old?->snooze_days ?? 7))];
    }
    public function format(Notice $row): array
    {
        return ['id'=>(int)$row->id,'title'=>(string)$row->title,'content'=>(string)$row->content,'image_file_id'=>$row->image_file_id ? (int)$row->image_file_id : null,'image_url'=>(string)($row->imageFile?->url ?? ''),'button_text'=>(string)($row->button_text ?? ''),'button_url'=>(string)($row->button_url ?? ''),'status'=>(int)$row->status,'sort'=>(int)$row->sort,'started_at'=>$row->started_at?->format('Y-m-d H:i:s'),'ended_at'=>$row->ended_at?->format('Y-m-d H:i:s'),'is_forced'=>(int)($row->is_forced ?? 0),'allow_snooze'=>(int)($row->allow_snooze ?? 1),'snooze_days'=>(int)($row->snooze_days ?? 7),'updated_at'=>$row->updated_at?->format('Y-m-d H:i:s')];
    }
}

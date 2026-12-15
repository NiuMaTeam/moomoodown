<?php

namespace app\admin\friendLink\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\File;
use app\common\model\FriendLink;

class FriendLinkService extends BasicService
{
    public function items(array $filters, int $page, int $pageSize): array
    {
        $query = FriendLink::query()->with('logoFile:id,url,path')->orderBy('sort')->orderByDesc('id');
        if (isset($filters['status'])) $query->where('status', (int)$filters['status']);
        if (!empty($filters['keyword'])) {
            $like = '%' . addcslashes((string)$filters['keyword'], '%_\\') . '%';
            $query->where(fn($q) => $q->where('name', 'like', $like)->orWhere('url', 'like', $like));
        }
        $result = $query->paginate($pageSize, ['*'], 'page', $page);
        return ['items' => array_map(fn($row) => $this->format($row), $result->items()), 'pagination' => ['page'=>(int)$result->currentPage(),'page_size'=>(int)$result->perPage(),'total'=>(int)$result->total()]];
    }

    public function create(array $data): array { return $this->format(FriendLink::query()->create($this->normalize($data))->load('logoFile:id,url,path')); }
    public function update(int $id, array $data): array { $row = $this->find($id); $row->fill($this->normalize($data, $row))->save(); return $this->format($row->fresh()->load('logoFile:id,url,path')); }
    public function updateStatus(int $id, int $status): array { $row = $this->find($id); $row->status = $status; $row->save(); return $this->format($row->load('logoFile:id,url,path')); }
    public function destroy(int $id): void { $this->find($id)->delete(); }

    private function find(int $id): FriendLink
    {
        $row = FriendLink::query()->find($id);
        if (!$row) throw new BusinessException('友情链接不存在', 40492);
        return $row;
    }

    private function normalize(array $data, ?FriendLink $old = null): array
    {
        $logoId = array_key_exists('logo_file_id', $data) ? ($data['logo_file_id'] ? (int)$data['logo_file_id'] : null) : $old?->logo_file_id;
        if ($logoId && !File::query()->whereKey($logoId)->exists()) throw new BusinessException('链接 Logo 文件不存在', 40493);
        $url = trim((string)($data['url'] ?? $old?->url ?? ''));
        if (!preg_match('#^https?://#i', $url)) throw new BusinessException('链接地址必须以 http:// 或 https:// 开头', 42203);
        return [
            'name' => trim((string)($data['name'] ?? $old?->name ?? '')), 'url' => $url,
            'description' => trim((string)($data['description'] ?? $old?->description ?? '')), 'logo_file_id' => $logoId,
            'target' => (string)($data['target'] ?? $old?->target ?? '_blank'), 'nofollow' => (int)($data['nofollow'] ?? $old?->nofollow ?? 0),
            'status' => (int)($data['status'] ?? $old?->status ?? 1), 'sort' => (int)($data['sort'] ?? $old?->sort ?? 0),
        ];
    }

    public function format(FriendLink $row): array
    {
        return ['id'=>(int)$row->id,'name'=>(string)$row->name,'url'=>(string)$row->url,'description'=>(string)($row->description ?? ''),'logo_file_id'=>$row->logo_file_id ? (int)$row->logo_file_id : null,'logo_url'=>(string)($row->logoFile?->url ?? ''),'target'=>(string)($row->target ?: '_blank'),'nofollow'=>(int)$row->nofollow,'status'=>(int)$row->status,'sort'=>(int)$row->sort,'updated_at'=>$row->updated_at?->format('Y-m-d H:i:s')];
    }
}

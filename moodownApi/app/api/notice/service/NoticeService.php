<?php
namespace app\api\notice\service;
use app\common\BasicService;
use app\common\model\Notice;
class NoticeService extends BasicService
{
    public function active(): array
    {
        $now = date('Y-m-d H:i:s');
        $rows = Notice::query()->with('imageFile:id,url,path')->where('status', 1)
            ->where(fn($q) => $q->whereNull('started_at')->orWhere('started_at', '<=', $now))
            ->where(fn($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $now))
            ->orderBy('sort')->orderByDesc('id')->limit(5)->get();
        return $rows->map(fn($row) => ['id'=>(int)$row->id,'title'=>(string)$row->title,'content'=>(string)$row->content,'image_url'=>(string)($row->imageFile?->url ?? ''),'button_text'=>(string)($row->button_text ?? ''),'button_url'=>(string)($row->button_url ?? ''),'is_forced'=>(bool)($row->is_forced ?? 0),'allow_snooze'=>(bool)($row->allow_snooze ?? 1),'snooze_days'=>(int)($row->snooze_days ?? 7),'updated_at'=>$row->updated_at?->format('Y-m-d H:i:s')])->all();
    }
}

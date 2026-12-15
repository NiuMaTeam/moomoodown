<?php
namespace app\admin\verification\controller;
use app\common\BasicController;
use support\Request;
class VerificationController extends BasicController
{
    public function types(Request $request){ return $this->success($this->logic->types()); }
    public function storeType(Request $request){ return $this->success($this->logic->storeType($this->typePayload($request)), '认证类型已创建'); }
    public function updateType(Request $request,int $id){ return $this->success($this->logic->updateType($id,$this->typePayload($request)), '认证类型已更新'); }
    public function destroyType(Request $request,int $id){ $this->logic->destroyType($id); return $this->success(null,'认证类型已删除'); }
    public function applications(Request $request){ $p=$this->validate($request,['page'=>'nullable|integer|min:1','page_size'=>'nullable|integer|min:1|max:100','status'=>'nullable|string|in:pending,approved,rejected']); $r=$this->logic->applications($p); return $this->paginated($r['items'],$r['page'],$r['page_size'],$r['total']); }
    public function review(Request $request,int $id){ $p=$this->validate($request,['status'=>'required|string|in:approved,rejected','review_note'=>'nullable|string|max:500']); return $this->success($this->logic->review($id,$p,(int)($request->admin_user_id ?? 0)),'审核完成'); }
    private function typePayload(Request $request): array { return $this->validate($request,['name'=>'required|string|max:50','code'=>'required|string|max:50','description'=>'nullable|string|max:255','requirements'=>'nullable|string|max:2000','icon_file_id'=>'nullable|integer|min:1','status'=>'nullable|integer|in:0,1','sort'=>'nullable|integer|min:0|max:99999']); }
}

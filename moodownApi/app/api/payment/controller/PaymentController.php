<?php
namespace app\api\payment\controller;
use app\common\BasicController;
use support\Request;
class PaymentController extends BasicController
{
    public function recharge(Request $r){$p=$this->validate($r,['amount'=>'required|numeric|min:0.01|max:100000','client_type'=>'nullable|string|in:pc,mobile']);return $this->success($this->logic->recharge($r,(float)$p['amount'],(string)($p['client_type']??'pc')));}
    public function purchaseResource(Request $r,int $id){$p=$this->validate($r,['client_type'=>'nullable|string|in:pc,mobile','pay_method'=>'nullable|string|in:alipay,balance,points']);return $this->success($this->logic->purchaseResource($r,$id,(string)($p['client_type']??'pc'),(string)($p['pay_method']??'alipay')));}
    public function status(Request $r,string $no){return $this->success($this->logic->status($r,$no));}
    public function account(Request $r){$p=$this->validate($r,['page'=>'nullable|integer|min:1','page_size'=>'nullable|integer|min:1|max:50']);return $this->success($this->logic->account($r,(int)($p['page']??1),(int)($p['page_size']??10)));}
    public function bindWithdrawAccount(Request $r){$p=$this->validate($r,['account_name'=>'required|string|max:80','account_no'=>'required|string|max:160']);return $this->success($this->logic->bindWithdrawAccount($r,$p),'支付宝账户已保存');}
    public function withdraw(Request $r){$p=$this->validate($r,['amount'=>'required|numeric|min:0.01|max:100000','remark'=>'nullable|string|max:500']);return $this->success($this->logic->withdraw($r,(float)$p['amount'],(string)($p['remark']??'')),'提现申请已提交');}
    public function alipayNotify(Request $r){return response($this->logic->alipayNotify($r),200,['Content-Type'=>'text/plain']);}
    public function alipayReturn(Request $r){return redirect($this->logic->alipayReturn($r));}
}

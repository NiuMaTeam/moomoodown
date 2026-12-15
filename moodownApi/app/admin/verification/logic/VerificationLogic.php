<?php
namespace app\admin\verification\logic;
use app\common\BasicLogic;
class VerificationLogic extends BasicLogic
{
    public function types(){return $this->service->types();} public function storeType($p){return $this->service->storeType($p);} public function updateType($id,$p){return $this->service->updateType($id,$p);} public function destroyType($id){return $this->service->destroyType($id);} public function applications($p){return $this->service->applications($p);} public function review($id,$p,$adminId){return $this->service->review($id,$p,$adminId);}
}
